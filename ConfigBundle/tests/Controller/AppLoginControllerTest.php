<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Controller;

use c975L\ConfigBundle\Controller\AppLoginController;
use c975L\ConfigBundle\Entity\Child;
use c975L\ConfigBundle\Entity\Passkey;
use c975L\ConfigBundle\Model\OAuthIdentity;
use c975L\ConfigBundle\Model\OAuthResolution;
use c975L\ConfigBundle\Security\ChildAuthenticator;
use c975L\ConfigBundle\Security\LoginCode;
use c975L\ConfigBundle\Security\MemberAuthenticator;
use c975L\ConfigBundle\Security\NativeLoginProviderInterface;
use c975L\ConfigBundle\Security\OAuthLoginProviderInterface;
use c975L\ConfigBundle\Security\OAuthLoginProviderRegistry;
use c975L\ConfigBundle\Service\AppLoginOffer;
use c975L\ConfigBundle\Service\AppTokenManager;
use c975L\ConfigBundle\Service\LastLoginRecorder;
use c975L\ConfigBundle\Service\NativeIdentityVerifier;
use c975L\ConfigBundle\Service\OAuthUserResolver;
use c975L\ConfigBundle\Service\OneTimeStore;
use c975L\ConfigBundle\Service\PasskeyManager;
use c975L\ConfigBundle\Service\PasskeyNotifier;
use c975L\ConfigBundle\Tests\Fixtures\UserStub;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Core\Exception\DisabledException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

// Every way in ends on the app's own token, a refusal that can be shown, or the browser; a passkey is added on a grant, never on the token alone
class AppLoginControllerTest extends TestCase
{
    private OneTimeStore $store;

    private UserStub $member;

    protected function setUp(): void
    {
        $this->store = new OneTimeStore(new ArrayAdapter());
        $this->member = new UserStub()->withId(7);
    }

    private function controller(bool $app = true, bool $passkeys = true, ?MemberAuthenticator $members = null, ?PasskeyManager $manager = null, ?UserInterface $signedIn = null): AppLoginController
    {
        $tokens = $this->createStub(AppTokenManager::class);
        $tokens->method('schemes')->willReturn($app ? ['item'] : []);
        $tokens->method('open')->willReturn('the-token');
        if (null === $members) {
            $members = $this->createStub(MemberAuthenticator::class);
            $members->method('authenticate')->willReturn($this->member);
        }
        $manager ??= $this->createStub(PasskeyManager::class);
        $manager->method('isEnabled')->willReturn($passkeys);
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnArgument(0);

        $controller = new AppLoginController($tokens, $manager, $this->store, $members, $this->createStub(LastLoginRecorder::class), $translator);
        $tokenStorage = new TokenStorage();
        if (null !== $signedIn) {
            $tokenStorage->setToken(new UsernamePasswordToken($signedIn, 'app'));
        }
        $container = new Container();
        $container->set('security.token_storage', $tokenStorage);
        $controller->setContainer($container);

        return $controller;
    }

    /** @param array<string, mixed>|null $body */
    private function post(?array $body = []): Request
    {
        return Request::create('https://example.test/app/api/login', 'POST', content: null === $body ? 'nonsense' : json_encode($body));
    }

    /** @return array<string, mixed> */
    private function read(Response $response, int $status = 200): array
    {
        $this->assertSame($status, $response->getStatusCode());

        return json_decode((string) $response->getContent(), true);
    }

    private function loginCode(bool $required = false): LoginCode
    {
        $loginCode = $this->createStub(LoginCode::class);
        $loginCode->method('isRequired')->willReturn($required);

        return $loginCode;
    }

    // A member signed in: their token, kept by nothing on the way, and the right to add this phone
    public function testAPasswordOpensTheApp(): void
    {
        $response = $this->controller()->password($this->post(['email' => 'user@example.test', 'password' => 'right', 'label' => 'Pixel']), $this->loginCode());
        $answer = $this->read($response);

        $this->assertSame('the-token', $answer['token']);
        $this->assertSame('user@example.test', $answer['identifier']);
        $this->assertFalse($answer['child']);
        $this->assertNull($answer['notice']);
        $this->assertNotNull($this->store->read('passkey_grant', $answer['passkey']));
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    public function testNoPasskeyIsOfferedWhereTheyAreOff(): void
    {
        $this->assertNull($this->read($this->controller(passkeys: false)->password($this->post(), $this->loginCode()))['passkey']);
    }

    // A wrong password says so, a body that is no JSON being read as empty
    public function testARefusalIsShownAsTheSiteWouldSayIt(): void
    {
        $members = $this->createStub(MemberAuthenticator::class);
        $members->method('authenticate')->willThrowException(new BadCredentialsException());

        $this->assertSame(['error' => 'refused', 'message' => 'Invalid credentials.'], $this->read($this->controller(members: $members)->password($this->post(null), $this->loginCode()), 422));
    }

    // The emailed code is typed on the site
    public function testAnAdminIsSentToTheBrowser(): void
    {
        $this->assertSame(['error' => 'browser'], $this->read($this->controller()->password($this->post(), $this->loginCode(true)), 409));
    }

    // A child gets a token and no right to a passkey
    public function testAChildSignsIn(): void
    {
        $children = $this->createStub(ChildAuthenticator::class);
        $children->method('authenticate')->willReturn(new Child()->setPseudo('item-1'));
        $answer = $this->read($this->controller()->child($this->post(['pseudo' => 'item-1']), $children));

        $this->assertSame(['the-token', 'item-1', true, null], [$answer['token'], $answer['identifier'], $answer['child'], $answer['passkey']]);

        $children = $this->createStub(ChildAuthenticator::class);
        $children->method('authenticate')->willThrowException(new BadCredentialsException());
        $this->assertSame('refused', $this->read($this->controller()->child($this->post(), $children), 422)['error']);
    }

    private function provider(string $class = NativeLoginProviderInterface::class, array $audiences = ['com.example.app']): OAuthLoginProviderRegistry
    {
        $provider = $this->createStub($class);
        $provider->method('getName')->willReturn('Google');
        if (NativeLoginProviderInterface::class === $class) {
            $provider->method('getNativeAudiences')->willReturn($audiences);
        }
        $registry = $this->createStub(OAuthLoginProviderRegistry::class);
        $registry->method('get')->willReturn($provider);

        return $registry;
    }

    private function signInWith(OAuthResolution $resolution, bool $verified = true, ?OAuthLoginProviderRegistry $registry = null, ?MemberAuthenticator $members = null): Response
    {
        $verifier = $this->createStub(NativeIdentityVerifier::class);
        $verifier->method('verify')->willReturn($verified ? new OAuthIdentity('user@example.test', true) : null);
        $resolver = $this->createStub(OAuthUserResolver::class);
        $resolver->method('resolve')->willReturn($resolution);

        return $this->controller(members: $members)->provider('google', $this->post(['token' => 'an-id-token']), $registry ?? $this->provider(), $verifier, $resolver);
    }

    // The provider is kept with the right to add a passkey, and a password replaced on the way is said
    public function testAProviderSignsIn(): void
    {
        $answer = $this->read($this->signInWith(new OAuthResolution($this->member, true)));

        $this->assertSame('the-token', $answer['token']);
        $this->assertSame('flash.oauth_password_reset', $answer['notice']);
        $this->assertSame('{"user":7,"provider":"Google"}', $this->store->read('passkey_grant', $answer['passkey']));
    }

    public function testAProviderRefusedSaysWhy(): void
    {
        $this->assertSame('flash.oauth_login_failed', $this->read($this->signInWith(new OAuthResolution($this->member), false), 422)['message']);
        $this->assertSame('flash.oauth_registration_closed', $this->read($this->signInWith(OAuthResolution::refused(OAuthResolution::REASON_REGISTRATION_CLOSED)), 422)['message']);
    }

    // An account the site's own user checker keeps out stays out, as on the web
    public function testAProviderAccountTheSiteKeepsOutIsRefused(): void
    {
        $members = $this->createStub(MemberAuthenticator::class);
        $members->method('check')->willThrowException(new DisabledException());

        $this->assertSame('refused', $this->read($this->signInWith(new OAuthResolution($this->member), members: $members), 422)['error']);
    }

    // The questions of a first sign-up are the site's to ask
    public function testAFirstSignUpWithQuestionsGoesToTheBrowser(): void
    {
        $this->assertSame('browser', $this->read($this->signInWith(OAuthResolution::refused(OAuthResolution::REASON_SIGN_UP_PENDING)), 409)['error']);
        $this->assertSame('browser', $this->read($this->signInWith(OAuthResolution::redirected('/item')), 409)['error']);
    }

    public function testAProviderWithoutNativeWindowIsNotFound(): void
    {
        $this->expectException(NotFoundHttpException::class);

        $this->signInWith(new OAuthResolution($this->member), registry: $this->provider(OAuthLoginProviderInterface::class));
    }

    public function testAnUndeclaredAppOpensNoProvider(): void
    {
        $this->expectException(NotFoundHttpException::class);

        $this->signInWith(new OAuthResolution($this->member), registry: $this->provider(audiences: []));
    }

    public function testTheNonceIsTheSites(): void
    {
        $verifier = $this->createStub(NativeIdentityVerifier::class);
        $verifier->method('nonce')->willReturn('a-nonce');

        $this->assertSame(['nonce' => 'a-nonce'], $this->read($this->controller()->nonce($verifier)));
    }

    // A key opens its account, unless the site keeps that account out
    public function testAPasskeySignsIn(): void
    {
        $manager = $this->createStub(PasskeyManager::class);
        $manager->method('requestOptions')->willReturn('{"challenge":"abc"}');
        $manager->method('authenticate')->willReturn(new Passkey()->setUser($this->member));

        $this->assertSame(['challenge' => 'abc'], $this->read($this->controller(manager: $manager)->passkeyOptions($this->post())));
        $answer = $this->read($this->controller(manager: $manager)->passkey($this->post(['credential' => ['id' => 'key']])));
        $this->assertSame(['the-token', null], [$answer['token'], $answer['passkey']]);

        $members = $this->createStub(MemberAuthenticator::class);
        $members->method('check')->willThrowException(new DisabledException());
        $this->assertSame('refused', $this->read($this->controller(members: $members, manager: $manager)->passkey($this->post()), 422)['error']);
    }

    public function testAnUnknownPasskeyIsRefused(): void
    {
        $this->assertSame('text.passkey_unknown', $this->read($this->controller()->passkey($this->post()), 422)['message']);
    }

    public function testPasskeysOffAreNotFound(): void
    {
        $this->expectException(NotFoundHttpException::class);

        $this->controller(passkeys: false)->passkeyOptions($this->post());
    }

    // The grant is read for the options then spent on the key, the member told
    public function testAGrantAddsOnePhone(): void
    {
        $grant = $this->store->keep('passkey_grant', '{"user":7,"provider":"Google"}', 60);
        $manager = $this->createMock(PasskeyManager::class);
        $manager->method('creationOptions')->willReturn('{"challenge":"abc"}');
        $manager->expects($this->once())->method('register')->with($this->anything(), $this->member, '{"id":"key"}', 'Google', 'iPhone')->willReturn(new Passkey());
        $notifier = $this->createMock(PasskeyNotifier::class);
        $notifier->expects($this->once())->method('notifyAdded')->with($this->member);
        $controller = $this->controller(manager: $manager, signedIn: $this->member);
        $add = $this->post(['grant' => $grant, 'credential' => ['id' => 'key'], 'device' => 'iPhone']);

        $this->assertSame(['challenge' => 'abc'], $this->read($controller->addOptions($this->post(['grant' => $grant]))));
        $this->assertSame(204, $controller->add($add, $notifier)->getStatusCode());
        $this->assertSame('refused', $this->read($controller->add($add, $notifier), 422)['error']);
    }

    // The token alone, or another account's grant, adds nothing
    public function testNoPhoneIsAddedWithoutItsOwnGrant(): void
    {
        $grant = $this->store->keep('passkey_grant', '{"user":8,"provider":null}', 60);

        $this->assertSame('refused', $this->read($this->controller(signedIn: $this->member)->addOptions($this->post()), 422)['error']);
        $this->assertSame('refused', $this->read($this->controller(signedIn: $this->member)->addOptions($this->post(['grant' => $grant])), 422)['error']);
    }

    // A child's profile holds no key
    public function testAChildAddsNoPasskey(): void
    {
        $this->expectException(AccessDeniedException::class);

        $this->controller(signedIn: new Child()->setPseudo('item-1'))->addOptions($this->post());
    }

    public function testTheOfferIsTheSites(): void
    {
        $offer = $this->createStub(AppLoginOffer::class);
        $offer->method('describe')->willReturn(['passkeys' => true]);

        $this->assertSame(['passkeys' => true], $this->read($this->controller()->offer($this->post(), $offer)));
    }

    // A site without an app has none of this
    public function testASiteWithoutAnAppOffersNothing(): void
    {
        $this->expectException(NotFoundHttpException::class);

        $this->controller(app: false)->offer($this->post(), $this->createStub(AppLoginOffer::class));
    }
}
