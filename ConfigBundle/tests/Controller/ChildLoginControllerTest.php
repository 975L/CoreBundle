<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Controller;

use c975L\ConfigBundle\Controller\ChildLoginController;
use c975L\ConfigBundle\Entity\Child;
use c975L\ConfigBundle\Security\ChildProfileLoader;
use c975L\ConfigBundle\Security\SignUpTargetPath;
use c975L\ConfigBundle\Service\LocalizedRouteNegotiator;
use c975L\ConfigBundle\Service\LocalizedUrlGenerator;
use c975L\ConfigBundle\Service\SiteLocales;
use c975L\ConfigBundle\Tests\Controller\Management\ControllerContainerTestTrait;
use c975L\UiBundle\Twig\FormUrlExtension;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\RateLimiter\Storage\InMemoryStorage;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Core\Exception\InvalidCsrfTokenException;
use Symfony\Component\Security\Core\Exception\TooManyLoginAttemptsAuthenticationException;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;
use Symfony\Component\Security\Http\SecurityRequestAttributes;
use Symfony\Contracts\Translation\TranslatorInterface;

// The children's door run on its own, the child's profile, the password check and the sign-in stubbed
class ChildLoginControllerTest extends TestCase
{
    use ControllerContainerTestTrait;

    // A parent arriving from the children's door is told the three steps, then sent to the sign-up form with the profiles kept as the page signing in lands on
    public function testSignUpTellsTheStepsAndKeepsTheProfilesForTheSignIn(): void
    {
        [$requestStack, $session] = $this->createRequestStackWithSession();
        $formUrl = $this->createStub(FormUrlExtension::class);
        $formUrl->method('getFormUrl')->willReturn('/register');

        $response = $this->controller(null, requestStack: $requestStack)->signUp($requestStack->getCurrentRequest(), $formUrl);

        $this->assertSame('/register', $response->headers->get('Location'));
        $this->assertSame('/kid-sign-in', $session->get('_security.main.target_path'));
        $this->assertSame(['text.child_sign_up_steps'], $session->getFlashBag()->get('info'));
    }

    // The right pseudo and password sign the child in, kept signed in on the device, and date the sign-in
    public function testTheRightPasswordSignsTheChildIn(): void
    {
        $child = new Child()->setPseudo('item-1');
        $security = $this->createMock(Security::class);
        $security->expects($this->once())->method('login')->with($child, 'form_login')->willReturn(new Response('signed in'));

        $response = $this->controller($child, security: $security)->login($this->post('Item-1 ', 'right'), $this->authenticationUtils());

        $this->assertSame('signed in', $response->getContent());
        $this->assertNotNull($child->getLastLogin());
    }

    // A wrong password, an unknown pseudo or a bad token sends back to the form with the pseudo typed and the reason
    public function testRefusalsGoBackToTheForm(): void
    {
        $child = new Child()->setPseudo('item-1');

        $this->assertInstanceOf(BadCredentialsException::class, $this->refusal($this->controller($child), $this->post('item-1', 'wrong')));
        $this->assertInstanceOf(BadCredentialsException::class, $this->refusal($this->controller(null), $this->post('item-2', 'right')));
        $this->assertInstanceOf(InvalidCsrfTokenException::class, $this->refusal($this->controller($child, csrfValid: false), $this->post('item-1', 'right')));
    }

    // Past the attempts allowed, even the right password waits
    public function testTooManyAttemptsAreThrottled(): void
    {
        $controller = $this->controller(new Child()->setPseudo('item-1'), limit: 2);
        $this->refusal($controller, $this->post('item-1', 'wrong'));
        $this->refusal($controller, $this->post('item-1', 'wrong'));

        $this->assertInstanceOf(TooManyLoginAttemptsAuthenticationException::class, $this->refusal($controller, $this->post('item-1', 'right')));
    }

    // Past the attempts allowed on a pseudo, from however many addresses, even the right password waits
    public function testTooManyAttemptsOnAPseudoAreThrottledWhateverTheAddress(): void
    {
        $controller = $this->controller(new Child()->setPseudo('item-1'), pseudoLimit: 2);
        $this->refusal($controller, $this->post('item-1', 'wrong', '192.0.2.1'));
        $this->refusal($controller, $this->post('item-1', 'wrong', '192.0.2.2'));

        $this->assertInstanceOf(TooManyLoginAttemptsAuthenticationException::class, $this->refusal($controller, $this->post('item-1', 'right', '192.0.2.3')));
    }

    // A site without the children's profiles answers 404
    public function testDisabledAnswersNotFound(): void
    {
        $this->expectException(NotFoundHttpException::class);
        $this->controller(null, enabled: false)->login(new Request(), $this->authenticationUtils());
    }

    // The refusal stored for the form once the request is sent back to it
    private function refusal(ChildLoginController $controller, Request $request): mixed
    {
        $response = $controller->login($request, $this->authenticationUtils());
        $this->assertSame(Response::HTTP_SEE_OTHER, $response->getStatusCode());
        $this->assertSame('/kid-sign-in', $response->headers->get('Location'));

        return $request->getSession()->get(SecurityRequestAttributes::AUTHENTICATION_ERROR);
    }

    // A sign-in posted with the pseudo and password given
    private function post(string $pseudo, string $password, string $address = '127.0.0.1'): Request
    {
        $request = new Request(request: ['pseudo' => $pseudo, 'password' => $password, '_csrf_token' => 'token'], server: ['REMOTE_ADDR' => $address]);
        $request->setMethod('POST');
        $request->setSession(new Session(new MockArraySessionStorage()));

        return $request;
    }

    private function authenticationUtils(): AuthenticationUtils
    {
        return new AuthenticationUtils(new RequestStack());
    }

    // The controller over the profile found, the password "right" alone valid
    private function controller(?Child $child, bool $enabled = true, bool $csrfValid = true, ?Security $security = null, int $limit = 5, int $pseudoLimit = 25, ?RequestStack $requestStack = null): ChildLoginController
    {
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnCallback(static fn (string $id): string => $id);
        $loader = $this->createStub(ChildProfileLoader::class);
        $loader->method('isEnabled')->willReturn($enabled);
        $loader->method('byPseudo')->willReturn($child);
        $hasher = $this->createStub(UserPasswordHasherInterface::class);
        $hasher->method('isPasswordValid')->willReturnCallback(static fn ($user, string $password): bool => 'right' === $password);
        $localizedUrl = $this->createStub(LocalizedUrlGenerator::class);
        $localizedUrl->method('path')->willReturn('/kid-sign-in');
        $limiter = new RateLimiterFactory(['id' => 'child', 'policy' => 'sliding_window', 'limit' => $limit, 'interval' => '15 minutes'], new InMemoryStorage());
        $pseudoLimiter = new RateLimiterFactory(['id' => 'child_pseudo', 'policy' => 'sliding_window', 'limit' => $pseudoLimit, 'interval' => '15 minutes'], new InMemoryStorage());

        $controller = new ChildLoginController($loader, $this->createStub(LocalizedRouteNegotiator::class), $localizedUrl, new SiteLocales(['fr', 'en'], 'fr'), $security ?? $this->createStub(Security::class), $hasher, $this->createStub(EntityManagerInterface::class), $limiter, $pseudoLimiter, new SignUpTargetPath(new RequestStack(), $security ?? $this->createStub(Security::class)), $translator);
        $controller->setContainer($this->createContainer(['security.csrf.token_manager' => $this->createCsrfTokenManager($csrfValid), 'security.authorization_checker' => $this->createAuthorizationChecker(false), 'request_stack' => $requestStack ?? new RequestStack()]));

        return $controller;
    }
}
