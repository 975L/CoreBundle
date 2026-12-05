<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Controller;

use c975L\UiBundle\Controller\ReportController;
use c975L\UiBundle\Entity\Form;
use c975L\UiBundle\Entity\Report;
use c975L\UiBundle\Model\ReportTarget;
use c975L\UiBundle\Registry\ReportTargetRegistry;
use c975L\UiBundle\Service\FormBotProtection;
use c975L\UiBundle\Service\RateLimiterGuard;
use c975L\UiBundle\Service\ReportPolicy;
use c975L\UiBundle\Service\ReportService;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Contracts\Translation\TranslatorInterface;

// The gates the public route closes, and what an accepted submission does - what is rendered needs a Twig runtime and is left to the templates
class ReportControllerTest extends TestCase
{
    private RequestStack $requestStack;

    protected function setUp(): void
    {
        $this->requestStack = new RequestStack();
    }

    private function controller(bool $enabled, ?ReportTarget $target, ReportService $service, FormInterface $form, bool $suspicious = false, bool $hasForm = true): ReportController
    {
        $policy = $this->createStub(ReportPolicy::class);
        $policy->method('isEnabled')->willReturn($enabled);
        $policy->method('form')->willReturn($hasForm ? new Form()->setName('report')->setEnabled(true) : null);
        $registry = $this->createStub(ReportTargetRegistry::class);
        $registry->method('resolve')->willReturn($target);
        $botProtection = $this->createStub(FormBotProtection::class);
        $botProtection->method('isSuspicious')->willReturn($suspicious);
        $rateLimiterGuard = $this->createStub(RateLimiterGuard::class);
        $rateLimiterGuard->method('isAcceptedForIp')->willReturn(true);

        $controller = new class ($policy, $registry, $service, $botProtection, $rateLimiterGuard, $this->createStub(TranslatorInterface::class), null, $form) extends ReportController {
            public function __construct(ReportPolicy $a, ReportTargetRegistry $b, ReportService $c, FormBotProtection $d, RateLimiterGuard $e, TranslatorInterface $f, mixed $g, private readonly FormInterface $form)
            {
                parent::__construct($a, $b, $c, $d, $e, $f, $g);
            }

            protected function createForm(string $type, mixed $data = null, array $options = []): FormInterface
            {
                return $this->form;
            }

            protected function generateUrl(string $route, array $parameters = [], int $referenceType = 1): string
            {
                return '/report';
            }

            protected function render(string $view, array $parameters = [], ?Response $response = null): Response
            {
                return new Response('form');
            }
        };

        $container = new Container();
        $container->set('request_stack', $this->requestStack);
        $controller->setContainer($container);

        return $controller;
    }

    private function request(string $method): Request
    {
        $request = Request::create('/report/page/item-1/0', $method);
        $request->setSession(new Session(new MockArraySessionStorage()));
        $this->requestStack->push($request);

        return $request;
    }

    private function submittedForm(): FormInterface
    {
        return $this->createConfiguredStub(FormInterface::class, ['isSubmitted' => true, 'isValid' => true, 'getName' => 'report']);
    }

    // A thing closed to reports answers as if it did not exist, a forged post included
    public function testAClosedThingIsNotFound(): void
    {
        $service = $this->createMock(ReportService::class);
        $service->expects($this->never())->method('submit');

        $this->expectException(NotFoundHttpException::class);

        $this->controller(false, new ReportTarget('item-1', '/item-1'), $service, $this->submittedForm())->new('page', 'item-1', 0, $this->request('POST'));
    }

    // A thing its owner does not show, or a step out of range, answers the same
    public function testAnUnresolvedThingIsNotFound(): void
    {
        $this->expectException(NotFoundHttpException::class);

        $this->controller(true, null, $this->createStub(ReportService::class), $this->submittedForm())->new('page', 'item-1', 9, $this->request('GET'));
    }

    // An accepted report is stored and the visitor sent back to the page it is about
    public function testAnAcceptedReportIsStored(): void
    {
        $service = $this->createMock(ReportService::class);
        $service->expects($this->once())->method('create')->with('page', 'item-1', 0, $this->callback(static fn (ReportTarget $target): bool => 'http://localhost/item-1' === $target->url))->willReturn(new Report());
        $service->expects($this->once())->method('fill')->willReturnArgument(0);
        $service->expects($this->once())->method('submit');

        $response = $this->controller(true, new ReportTarget('item-1', '/item-1'), $service, $this->submittedForm())->new('page', 'item-1', 0, $this->request('POST'));

        // A path from the site's root made a whole url, the e-mail and the console opening it from elsewhere
        $this->assertSame('http://localhost/item-1', $response->headers->get('Location'));
    }

    // With the report form deleted or switched off, the route answers as if it did not exist
    public function testAMissingFormIsNotFound(): void
    {
        $service = $this->createMock(ReportService::class);
        $service->expects($this->never())->method('submit');

        $this->expectException(NotFoundHttpException::class);

        $this->controller(true, new ReportTarget('item-1', '/item-1'), $service, $this->submittedForm(), hasForm: false)->new('page', 'item-1', 0, $this->request('POST'));
    }

    // A submission looking like a bot is answered like a first display and stored nowhere
    public function testASuspiciousReportIsNotStored(): void
    {
        $service = $this->createMock(ReportService::class);
        $service->method('create')->willReturn(new Report());
        $service->expects($this->never())->method('submit');

        $response = $this->controller(true, new ReportTarget('item-1', '/item-1'), $service, $this->createConfiguredStub(FormInterface::class, ['isSubmitted' => false, 'getName' => 'report']), true)->new('page', 'item-1', 0, $this->request('POST'));

        $this->assertSame('form', $response->getContent());
    }
}
