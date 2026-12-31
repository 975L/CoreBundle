<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\EventSubscriber;

use c975L\ConfigBundle\Entity\Passkey;
use c975L\ConfigBundle\EventSubscriber\PasskeyOfferSubscriber;
use c975L\ConfigBundle\Repository\PasskeyRepository;
use c975L\ConfigBundle\Security\LoginCode;
use c975L\ConfigBundle\Security\PasskeyOffer;
use c975L\ConfigBundle\Service\PasskeyManager;
use c975L\ConfigBundle\Tests\Fixtures\UserStub;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Http\Authenticator\AuthenticatorInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;

// Who is offered the fingerprint after their password, and who goes straight on
class PasskeyOfferSubscriberTest extends TestCase
{
    // A device able to, an account without any: the offer comes first, the page asked for waiting behind it
    public function testAPasswordLoginIsOfferedIt(): void
    {
        $event = $this->login();
        $this->subscriber()->onLoginSuccess($event);

        $this->assertSame('/passkey/offer', $event->getResponse()?->headers->get('Location'));
        $this->assertSame('/catalog', $this->offer()->finish($event->getRequest()->getSession()));
    }

    // So is whoever just chose their password on an invitation, in either of its urls
    public function testAnInvitationIsOfferedIt(): void
    {
        foreach (['config_invitation', 'config_invitation_localized'] as $route) {
            $event = $this->login($route);
            $this->subscriber()->onLoginSuccess($event);

            $this->assertSame('/passkey/offer', $event->getResponse()?->headers->get('Location'));
        }
    }

    // A passkey tried in vain is offered again, even refused before on this device or added on another one
    public function testAFailedPasskeyIsOfferedAgain(): void
    {
        $event = $this->login(capable: PasskeyOffer::MISSED, cookies: [PasskeyOffer::COOKIE => '1']);
        $this->subscriber(passkeys: [new Passkey()])->onLoginSuccess($event);

        $this->assertSame('/passkey/offer', $event->getResponse()?->headers->get('Location'));
    }

    /** @return iterable<string, array{0: array<string, mixed>, 1?: array<string, mixed>}> */
    public static function straightOn(): iterable
    {
        yield 'another way in' => [['route' => 'config_passkey_login']];
        yield 'a device unable to' => [['capable' => '']];
        yield 'already asked on this device' => [['cookies' => [PasskeyOffer::COOKIE => '1']]];
        yield 'a mobile app waiting' => [['target' => '/app/connect?state=1']];
        yield 'an emailed code awaited' => [[], ['pending' => true]];
        yield 'a device already added' => [[], ['passkeys' => [new Passkey()]]];
        yield 'a site not offering it' => [[], ['enabled' => false]];
        yield 'a site not offering it any more, a try failed' => [['capable' => PasskeyOffer::MISSED], ['enabled' => false]];
    }

    // Everybody else goes where they were going
    /**
     * @param array<string, mixed> $login
     * @param array<string, mixed> $site
     */
    #[DataProvider('straightOn')]
    public function testEverybodyElseGoesStraightOn(array $login, array $site = []): void
    {
        $event = $this->login(...$login);
        $this->subscriber(...$site)->onLoginSuccess($event);

        $this->assertSame($login['target'] ?? '/catalog', $event->getResponse()?->headers->get('Location'));
    }

    /** @param array<string, string> $cookies */
    private function login(string $route = 'app_login', string $capable = '1', array $cookies = [], string $target = '/catalog'): LoginSuccessEvent
    {
        $request = Request::create('/login', 'POST', [PasskeyOffer::FIELD => $capable], $cookies);
        $request->attributes->set('_route', $route);
        $request->setSession(new Session(new MockArraySessionStorage()));
        $user = new UserStub();

        return new LoginSuccessEvent(
            $this->createStub(AuthenticatorInterface::class),
            new SelfValidatingPassport(new UserBadge('user@example.test', static fn (): UserStub => $user)),
            $this->createStub(TokenInterface::class),
            $request,
            new RedirectResponse($target),
            'main',
        );
    }

    /** @param list<Passkey> $passkeys */
    private function offer(bool $enabled = true, array $passkeys = []): PasskeyOffer
    {
        $manager = $this->createStub(PasskeyManager::class);
        $manager->method('isEnabled')->willReturn($enabled);
        $repository = $this->createStub(PasskeyRepository::class);
        $repository->method('findByUser')->willReturn($passkeys);

        return new PasskeyOffer($manager, $repository);
    }

    /** @param list<Passkey> $passkeys */
    private function subscriber(bool $enabled = true, array $passkeys = [], bool $pending = false): PasskeyOfferSubscriber
    {
        $loginCode = $this->createStub(LoginCode::class);
        $loginCode->method('isPending')->willReturn($pending);
        $urlGenerator = $this->createStub(UrlGeneratorInterface::class);
        $urlGenerator->method('generate')->willReturn('/passkey/offer');

        return new PasskeyOfferSubscriber($this->offer($enabled, $passkeys), $loginCode, $urlGenerator);
    }
}
