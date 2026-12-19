<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Controller;

use c975L\ConfigBundle\Controller\OAuthLoginController;
use c975L\ConfigBundle\Controller\PasskeyController;
use c975L\ConfigBundle\Entity\Passkey;
use c975L\ConfigBundle\Repository\PasskeyRepository;
use c975L\ConfigBundle\Security\PasskeyOffer;
use c975L\ConfigBundle\Service\LocalizedUrlGenerator;
use c975L\ConfigBundle\Service\PasskeyManager;
use c975L\ConfigBundle\Service\PasskeyNotifier;
use c975L\ConfigBundle\Tests\Controller\Management\ControllerContainerTestTrait;
use c975L\ConfigBundle\Tests\Fixtures\UserStub;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Core\Exception\DisabledException;
use Symfony\Contracts\Translation\TranslatorInterface;

// The calls of the fingerprint's script, the key's own checks being PasskeyManagerTest's
class PasskeyControllerTest extends TestCase
{
    use ControllerContainerTestTrait;

    // The key's account is signed in, the page it was going to answered, and the provider the key was added under said to the session
    public function testAKnownKeySignsItsAccountIn(): void
    {
        $user = new UserStub();
        $security = $this->createMock(Security::class);
        $security->expects($this->once())->method('login')->with($user, 'form_login')->willReturn(new RedirectResponse('/account'));
        $request = $this->request();

        $response = $this->controller($this->manager(new Passkey()->setUser($user)->setProvider('Google')), $request)->login($request, $security);

        $this->assertSame(['redirect' => '/account'], json_decode((string) $response->getContent(), true));
        $this->assertSame('Google', $request->getSession()->get(OAuthLoginController::SESSION_OAUTH_LOGIN));
    }

    // A key proving nothing signs nobody in, and an account switched off is told why
    public function testARefusalSaysWhy(): void
    {
        $security = $this->createMock(Security::class);
        $security->expects($this->never())->method('login');
        $response = $this->controller($this->manager(null))->login($this->request(), $security);
        $this->assertSame(422, $response->getStatusCode());
        $this->assertSame(['error' => 'text.passkey_unknown'], json_decode((string) $response->getContent(), true));

        $security = $this->createStub(Security::class);
        $security->method('login')->willThrowException(new DisabledException());
        $this->assertSame(403, $this->controller($this->manager(new Passkey()->setUser(new UserStub())))->login($this->request(), $security)->getStatusCode());
    }

    // The device added, its member told, then sent on to the page they were going to
    public function testAddingADeviceTellsTheMember(): void
    {
        $request = $this->request();
        $manager = $this->manager(new Passkey());
        $offer = new PasskeyOffer($manager, $this->createStub(PasskeyRepository::class));
        $offer->start($request->getSession(), '/catalog');
        $notifier = $this->createMock(PasskeyNotifier::class);
        $notifier->expects($this->once())->method('notifyAdded');

        $response = $this->controller($manager, $request)->add($request, $notifier, $offer, $this->localizedUrl());

        $this->assertSame(['redirect' => '/catalog'], json_decode((string) $response->getContent(), true));
    }

    // A device refused tells nobody anything
    public function testADeviceRefusedIsNotAnnounced(): void
    {
        $manager = $this->manager(null);
        $notifier = $this->createMock(PasskeyNotifier::class);
        $notifier->expects($this->never())->method('notifyAdded');

        $this->assertSame(422, $this->controller($manager)->add($this->request(), $notifier, new PasskeyOffer($manager, $this->createStub(PasskeyRepository::class)), $this->localizedUrl())->getStatusCode());
    }

    // A member's own device goes, another account's being a 404
    public function testOnlyAnOwnDeviceIsRemoved(): void
    {
        $passkey = new Passkey();
        $manager = $this->createMock(PasskeyManager::class);
        $manager->method('isEnabled')->willReturn(true);
        $manager->expects($this->once())->method('remove')->with($passkey);
        $mine = $this->createStub(PasskeyRepository::class);
        $mine->method('findOneByUserAndId')->willReturn($passkey);
        $controller = $this->controller($manager);

        $this->assertSame('/account', $controller->delete(3, $this->request(), $mine, $this->localizedUrl())->headers->get('Location'));

        $this->expectException(NotFoundHttpException::class);
        $controller->delete(3, $this->request(), $this->createStub(PasskeyRepository::class), $this->localizedUrl());
    }

    // "Later" goes on to the page asked for and is not asked again on this device
    public function testLaterGoesOnAndIsRemembered(): void
    {
        $request = $this->request();
        $manager = $this->manager(null);
        $offer = new PasskeyOffer($manager, $this->createStub(PasskeyRepository::class));
        $offer->start($request->getSession(), '/catalog');

        $response = $this->controller($manager)->offer($request, $offer);

        $this->assertSame('/catalog', $response->headers->get('Location'));
        $this->assertSame(PasskeyOffer::COOKIE, $response->headers->getCookies()[0]->getName());
    }

    // Nothing answers while the site does not offer it
    public function testOffAnswersNotFound(): void
    {
        $this->expectException(NotFoundHttpException::class);
        $this->controller($this->manager(null, enabled: false))->loginOptions($this->request());
    }

    // A member's call without the page's own token is another site's
    public function testAMembersCallWithoutTheTokenIsDenied(): void
    {
        $this->expectException(AccessDeniedException::class);
        $this->controller($this->manager(null), csrfValid: false)->addOptions($this->request());
    }

    // A visitor holds no token, the page giving one starting a session for each of them
    public function testSigningInAsksForNoToken(): void
    {
        $response = $this->controller($this->manager(null), csrfValid: false)->login($this->request(), $this->createStub(Security::class));

        $this->assertSame(422, $response->getStatusCode());
    }

    // What another site's form is able to send is refused, for the challenge as for the answer
    #[TestWith(['application/x-www-form-urlencoded'])]
    #[TestWith(['text/plain'])]
    #[TestWith([null])]
    public function testSigningInFromAnotherSitesFormIsDenied(?string $contentType): void
    {
        $request = $this->request();
        $request->headers->set('Content-Type', $contentType);
        $controller = $this->controller($this->manager(new Passkey()->setUser(new UserStub())));
        $calls = [
            static fn (): Response => $controller->loginOptions($request),
            fn (): Response => $controller->login($request, $this->createStub(Security::class)),
        ];
        $denied = 0;

        foreach ($calls as $call) {
            try {
                $call();
            } catch (AccessDeniedException) {
                ++$denied;
            }
        }

        $this->assertSame(2, $denied);
    }

    private function request(): Request
    {
        $request = Request::create('/passkey/login', 'POST', server: ['CONTENT_TYPE' => 'application/json']);
        $request->setSession(new Session(new MockArraySessionStorage()));

        return $request;
    }

    private function localizedUrl(): LocalizedUrlGenerator
    {
        $localizedUrl = $this->createStub(LocalizedUrlGenerator::class);
        $localizedUrl->method('path')->willReturn('/account');

        return $localizedUrl;
    }

    // The manager answering that key to both ceremonies
    private function manager(?Passkey $passkey, bool $enabled = true): PasskeyManager
    {
        $manager = $this->createStub(PasskeyManager::class);
        $manager->method('isEnabled')->willReturn($enabled);
        $manager->method('authenticate')->willReturn($passkey);
        $manager->method('register')->willReturn($passkey);

        return $manager;
    }

    // The controller with a member signed in, on the request given for its flashes
    private function controller(PasskeyManager $manager, ?Request $request = null, bool $csrfValid = true): PasskeyController
    {
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnArgument(0);
        $requestStack = new RequestStack([$request ?? $this->request()]);
        $tokens = new TokenStorage();
        $user = new UserStub();
        $tokens->setToken(new UsernamePasswordToken($user, 'main', ['ROLE_USER']));

        $controller = new PasskeyController($manager, $translator);
        $controller->setContainer($this->createContainer([
            'security.csrf.token_manager' => $this->createCsrfTokenManager($csrfValid),
            'security.token_storage' => $tokens,
            'request_stack' => $requestStack,
        ]));

        return $controller;
    }
}
