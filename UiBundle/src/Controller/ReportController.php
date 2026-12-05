<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Controller;

use c975L\UiBundle\Entity\Form;
use c975L\UiBundle\Entity\Report;
use c975L\UiBundle\Form\FormSubmissionType;
use c975L\UiBundle\Model\ReportTarget;
use c975L\UiBundle\Registry\ReportTargetRegistry;
use c975L\UiBundle\Service\FormBotProtection;
use c975L\UiBundle\Service\RateLimiterGuard;
use c975L\UiBundle\Service\ReportPolicy;
use c975L\UiBundle\Service\ReportService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\Cache;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

// Served two ways from one route, like the review form: as a page of its own, and - to the fold under the thing reported (see components/Report/Link.html.twig) - as the form alone, fetched once the fold opens so the page around it carries no session. The form is the seeded "report" one, its fields the administrator's (see ReportFormSeeder); what is reported is named by the route and resolved by its owner, never read from the form
class ReportController extends AbstractController
{
    private const string SESSION_KEY = 'ui_report_started_at';

    // What the route accepts, read again by ReportRuntime so a template never draws a link to an url that cannot be built
    public const string TYPE_PATTERN = '[a-z][a-z0-9_]{0,49}';
    public const string KEY_PATTERN = '[A-Za-z0-9._-]{1,100}';
    public const int MAX_STEP = 9999;

    public function __construct(
        private readonly ReportPolicy $reportPolicy,
        private readonly ReportTargetRegistry $targetRegistry,
        private readonly ReportService $reportService,
        private readonly FormBotProtection $botProtection,
        private readonly RateLimiterGuard $rateLimiterGuard,
        private readonly TranslatorInterface $translator,
        private readonly ?RateLimiterFactoryInterface $reportLimiterFactory = null,
    ) {
    }

    // What the route names, or a 404 for anything closed to reports or that its owner does not show - the three levels read again here, a cached page or a forged post never outliving a switch
    private function targetOf(string $type, string $key, int $step): ReportTarget
    {
        $target = $this->reportPolicy->isEnabled($type, $key) ? $this->targetRegistry->resolve($type, $key, $step) : null;
        if (null === $target) {
            throw $this->createNotFoundException();
        }

        return $target;
    }

    // Whether a POST comes with no timed display (shown back filled) or looks like a bot (dropped), as [untimed, suspicious]
    /** @return array{bool, bool} */
    private function classify(Request $request, FormInterface $form): array
    {
        if (!$request->isMethod('POST')) {
            return [false, false];
        }
        if ($this->botProtection->isUntimed($request, self::SESSION_KEY)) {
            return [true, false];
        }

        return [false, $this->botProtection->isSuspicious($request, $form->getName(), self::SESSION_KEY)];
    }

    // Private and never stored: the page carries a session-bound honeypot and a csrf token
    #[Cache(maxage: 0, public: false, mustRevalidate: true)]
    #[Route(
        '/report/{type}/{key}/{step}',
        name: 'ui_report_new',
        requirements: [
            'type' => self::TYPE_PATTERN,
            'key' => self::KEY_PATTERN,
            'step' => '\d{1,4}',
        ],
        defaults: ['step' => 0],
        methods: ['GET', 'POST']
    )]
    public function new(string $type, string $key, int $step, Request $request): Response
    {
        $target = self::absolute($this->targetOf($type, $key, $step), $request);
        $uiForm = $this->reportPolicy->form() ?? throw $this->createNotFoundException();

        // Stated rather than left to the browser: injected into the page of the thing reported, a form with no action of its own posts to that page
        $form = $this->createForm(FormSubmissionType::class, null, [
            'fields' => $uiForm->getFields(),
            'action' => $this->generateUrl('ui_report_new', ['type' => $type, 'key' => $key, 'step' => $step]),
        ]);

        // Checked before handleRequest(), which is then skipped entirely so a bot gets the same answer and no hint
        [$untimed, $suspicious] = $this->classify($request, $form);
        if (!$suspicious) {
            $form->handleRequest($request);
        }
        if ($untimed) {
            $form->addError(new FormError($this->translator->trans('text.form_resend', [], 'ui')));
        }

        if (!$suspicious && !$untimed && $form->isSubmitted() && $form->isValid()) {
            $this->accept($this->reportOf($type, $key, $step, $target, $uiForm, (array) $form->getData(), $request), $request);

            return $this->redirect($target->url);
        }

        // Armed at display, once the submission is handled
        $this->botProtection->startTimer($request, self::SESSION_KEY);

        return $this->render(
            $request->isXmlHttpRequest() ? '@c975LUi/report/_form.html.twig' : '@c975LUi/report/new.html.twig',
            ['form' => $form->createView(), 'uiForm' => $uiForm, 'target' => $target],
        );
    }

    // The report a valid submission makes, what it is about taken from the route and what the visitor typed from the form
    private function reportOf(string $type, string $key, int $step, ReportTarget $target, Form $uiForm, array $data, Request $request): Report
    {
        return $this->reportService->fill($this->reportService->create($type, $key, $step, $target, $request->getLocale()), $uiForm, $data);
    }

    // The page a report is about as a whole url, a provider answering a path from the site's root: the e-mail and whatever reads the reports open it from elsewhere
    private static function absolute(ReportTarget $target, Request $request): ReportTarget
    {
        if (!str_starts_with($target->url, '/') || str_starts_with($target->url, '//')) {
            return $target;
        }

        return new ReportTarget($target->label, $request->getSchemeAndHttpHost() . $target->url, $target->where);
    }

    // The report stored and the site told, unless the caller has already had their share of attempts
    private function accept(Report $report, Request $request): void
    {
        if (!$this->rateLimiterGuard->isAcceptedForIp($this->reportLimiterFactory, $request->getClientIp())) {
            $this->addFlash('warning', $this->translator->trans('text.too_many_attempts', [], 'ui'));

            return;
        }

        $this->reportService->submit($report);
        $this->addFlash('success', $this->translator->trans('text.report_submitted', [], 'ui'));
    }
}
