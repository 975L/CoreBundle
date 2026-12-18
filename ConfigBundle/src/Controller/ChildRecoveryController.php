<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Controller;

use c975L\ConfigBundle\Security\ChildProfileLoader;
use c975L\ConfigBundle\Service\ChildRecoveryMailer;
use c975L\ConfigBundle\Service\LocalizedRouteNegotiator;
use c975L\ConfigBundle\Service\LocalizedUrlGenerator;
use c975L\ConfigBundle\Service\SiteLocales;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

// "I forgot my pseudo or my password" on the children's side: a child has no address of their own, so their parent's is typed and the answer goes there (see ChildRecoveryMailer). The page says the same whether the address is known or not
class ChildRecoveryController extends AbstractController
{
    use ChildProfilesTrait;

    public const string CSRF_ID = 'config_child_recovery';

    public function __construct(
        private readonly ChildProfileLoader $childProfileLoader,
        private readonly ChildRecoveryMailer $mailer,
        private readonly LocalizedRouteNegotiator $negotiator,
        private readonly LocalizedUrlGenerator $localizedUrl,
        private readonly SiteLocales $siteLocales,
        private readonly TranslatorInterface $translator,
        #[Autowire(service: 'limiter.c975l_child_recovery')]
        private readonly RateLimiterFactoryInterface $visitorLimiter,
        #[Autowire(service: 'limiter.c975l_child_recovery_address')]
        private readonly RateLimiterFactoryInterface $addressLimiter,
    ) {
    }

    // The form asking for the parent's address, then that address written to
    #[Route('/{_locale}/kid-sign-in/help', name: 'config_child_recovery_localized', requirements: ['_locale' => '%c975l_config.locales_pattern%'], methods: ['GET', 'POST'])]
    #[Route('/kid-sign-in/help', name: 'config_child_recovery', methods: ['GET', 'POST'])]
    public function recover(Request $request): Response
    {
        $this->ensureChildProfiles($this->childProfileLoader);
        if ($request->isMethod('POST')) {
            return $this->send($request);
        }

        $askedLanguage = $this->negotiator->redirectToAskedLanguage($request, $this->siteLocales->all(), 'config_child_recovery');

        return $this->negotiator->vary($request, $askedLanguage ?? $this->render('@c975LConfig/security/child_recovery.html.twig'));
    }

    // Counted per visitor, who is told, then per address, who is not: saying so would tell that somebody asked for it already
    private function send(Request $request): Response
    {
        $email = mb_strtolower(trim((string) $request->request->get('email')));
        $error = match (true) {
            !$this->isCsrfTokenValid(self::CSRF_ID, (string) $request->request->get('_csrf_token')) => $this->translator->trans('Invalid CSRF token.', [], 'security'),
            !$this->visitorLimiter->create((string) $request->getClientIp())->consume()->isAccepted() => $this->translator->trans('text.child_recovery_throttled', [], 'config'),
            default => null,
        };

        if (null === $error && $this->addressLimiter->create($email)->consume()->isAccepted()) {
            $this->mailer->send($email);
        }
        $this->addFlash(null === $error ? 'success' : 'danger', $error ?? $this->translator->trans('text.child_recovery_sent', [], 'config'));

        return $this->redirect($this->localizedUrl->path('config_child_recovery'), Response::HTTP_SEE_OTHER);
    }
}
