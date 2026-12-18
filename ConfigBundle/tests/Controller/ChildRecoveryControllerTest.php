<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Controller;

use c975L\ConfigBundle\Controller\ChildRecoveryController;
use c975L\ConfigBundle\Security\ChildProfileLoader;
use c975L\ConfigBundle\Service\ChildRecoveryMailer;
use c975L\ConfigBundle\Service\LocalizedRouteNegotiator;
use c975L\ConfigBundle\Service\LocalizedUrlGenerator;
use c975L\ConfigBundle\Service\SiteLocales;
use c975L\ConfigBundle\Tests\Controller\Management\ControllerContainerTestTrait;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\RateLimiter\Storage\InMemoryStorage;
use Symfony\Contracts\Translation\TranslatorInterface;

// A child's lost pseudo or password, the mailer deciding alone whether anything leaves
class ChildRecoveryControllerTest extends TestCase
{
    use ControllerContainerTestTrait;

    private Session $session;

    // The address typed is written to, however it was typed, and the page says the same of any address
    public function testTheAddressIsWrittenTo(): void
    {
        $mailer = $this->createMock(ChildRecoveryMailer::class);
        $mailer->expects($this->once())->method('send')->with('parent@example.test');

        $response = $this->controller($mailer)->recover($this->post(' Parent@Example.test '));

        $this->assertSame('/kid-sign-in/help', $response->headers->get('Location'));
        $this->assertSame(['text.child_recovery_sent'], $this->session->getFlashBag()->get('success'));
    }

    // An address asked for too often receives nothing more, and nobody is told
    public function testAnAddressIsNotFlooded(): void
    {
        $mailer = $this->createMock(ChildRecoveryMailer::class);
        $mailer->expects($this->once())->method('send');
        $controller = $this->controller($mailer, addressLimit: 1);

        $controller->recover($this->post('parent@example.test', '192.0.2.1'));
        $controller->recover($this->post('parent@example.test', '192.0.2.2'));

        $this->assertSame(['text.child_recovery_sent', 'text.child_recovery_sent'], $this->session->getFlashBag()->get('success'));
    }

    // A visitor trying addresses one after the other is stopped, and told
    public function testAVisitorIsThrottled(): void
    {
        $mailer = $this->createMock(ChildRecoveryMailer::class);
        $mailer->expects($this->once())->method('send');
        $controller = $this->controller($mailer, visitorLimit: 1);

        $controller->recover($this->post('parent@example.test'));
        $controller->recover($this->post('other@example.test'));

        $this->assertSame(['text.child_recovery_throttled'], $this->session->getFlashBag()->get('danger'));
    }

    // A bad token writes to nobody
    public function testABadTokenWritesToNobody(): void
    {
        $mailer = $this->createMock(ChildRecoveryMailer::class);
        $mailer->expects($this->never())->method('send');

        $this->controller($mailer, csrfValid: false)->recover($this->post('parent@example.test'));
    }

    // A site without the children's profiles answers 404
    public function testDisabledAnswersNotFound(): void
    {
        $this->expectException(NotFoundHttpException::class);
        $this->controller($this->createStub(ChildRecoveryMailer::class), enabled: false)->recover(new Request());
    }

    private function post(string $email, string $address = '127.0.0.1'): Request
    {
        return Request::create('/kid-sign-in/help', 'POST', ['email' => $email], server: ['REMOTE_ADDR' => $address]);
    }

    private function controller(ChildRecoveryMailer $mailer, bool $enabled = true, bool $csrfValid = true, int $visitorLimit = 10, int $addressLimit = 3): ChildRecoveryController
    {
        $loader = $this->createStub(ChildProfileLoader::class);
        $loader->method('isEnabled')->willReturn($enabled);
        $localizedUrl = $this->createStub(LocalizedUrlGenerator::class);
        $localizedUrl->method('path')->willReturn('/kid-sign-in/help');
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnArgument(0);
        $limiter = static fn (string $id, int $limit): RateLimiterFactory => new RateLimiterFactory(['id' => $id, 'policy' => 'sliding_window', 'limit' => $limit, 'interval' => '1 day'], new InMemoryStorage());

        $this->session = new Session(new MockArraySessionStorage());
        $request = new Request();
        $request->setSession($this->session);
        $requestStack = new RequestStack([$request]);

        $controller = new ChildRecoveryController($loader, $mailer, $this->createStub(LocalizedRouteNegotiator::class), $localizedUrl, new SiteLocales(['fr', 'en'], 'fr'), $translator, $limiter('visitor', $visitorLimit), $limiter('address', $addressLimit));
        $controller->setContainer($this->createContainer(['security.csrf.token_manager' => $this->createCsrfTokenManager($csrfValid), 'request_stack' => $requestStack]));

        return $controller;
    }
}
