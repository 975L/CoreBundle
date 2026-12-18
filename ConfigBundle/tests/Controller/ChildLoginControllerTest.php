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
use c975L\ConfigBundle\Security\ChildAuthenticator;
use c975L\ConfigBundle\Security\ChildLoginState;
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

// The children's door run on its own, the child's profile, the password check and the sign-in stubbed
class ChildLoginControllerTest extends TestCase
{
    use ControllerContainerTestTrait;

    // A parent arriving from the children's door is sent to the same sign-up form as every member, with the profiles kept as the page signing in lands on
    public function testSignUpKeepsTheProfilesForTheSignInWithoutABanner(): void
    {
        [$requestStack, $session] = $this->createRequestStackWithSession();
        $formUrl = $this->createStub(FormUrlExtension::class);
        $formUrl->method('getFormUrl')->willReturn('/register');

        $response = $this->controller(null, requestStack: $requestStack)->signUp($requestStack->getCurrentRequest(), $formUrl);

        $this->assertSame('/register', $response->headers->get('Location'));
        $this->assertSame('/kid-sign-in', $session->get('_security.main.target_path'));
        $this->assertSame([], $session->getFlashBag()->get('info'));
    }

    // The right pseudo and password sign the child in, kept signed in on the device, and date the sign-in
    public function testTheRightPasswordSignsTheChildIn(): void
    {
        $child = new Child()->setPseudo('item-1');
        $security = $this->createMock(Security::class);
        $security->expects($this->once())->method('login')->with($child, 'form_login')->willReturn(new Response('signed in'));

        $response = $this->controller($child, security: $security)->login($this->post('Item-1 ', 'right'));

        $this->assertSame('signed in', $response->getContent());
        $this->assertNotNull($child->getLastLogin());
    }

    // A wrong password, an unknown pseudo or a bad token sends back to the form with the pseudo typed and the reason
    public function testRefusalsGoBackToTheForm(): void
    {
        $child = new Child()->setPseudo('item-1');

        $this->assertSame(new BadCredentialsException()->getMessageKey(), $this->refusal($this->controller($child), $this->post('item-1', 'wrong')));
        $this->assertSame(new BadCredentialsException()->getMessageKey(), $this->refusal($this->controller(null), $this->post('item-2', 'right')));
        $this->assertSame(new InvalidCsrfTokenException()->getMessageKey(), $this->refusal($this->controller($child, csrfValid: false), $this->post('item-1', 'right')));
    }

    // A child typing on the members' page is sent back there, their pseudo and the reason kept apart from the members' own
    public function testARefusalFromTheMembersPageGoesBackThere(): void
    {
        $request = $this->post('item-1', 'wrong');
        $request->request->set(ChildLoginController::FROM_LOGIN, '1');

        $response = $this->controller(new Child()->setPseudo('item-1'))->login($request);

        $this->assertSame('/login', $response->headers->get('Location'));
        $this->assertSame(['config_child_login'], array_keys($request->getSession()->all()));
        $this->assertSame('item-1', $request->getSession()->get('config_child_login')['pseudo']);
    }

    // The page asked for before signing in survives a refusal on the children's own page
    public function testARefusalKeepsThePageAskedFor(): void
    {
        $request = $this->post('item-1', 'wrong');
        $request->request->set('_target_path', '/catalog');

        $response = $this->controller(new Child()->setPseudo('item-1'))->login($request);

        $this->assertSame('/kid-sign-in?_target_path=%2Fcatalog', $response->headers->get('Location'));
    }

    // Past the attempts allowed, even the right password waits
    public function testTooManyAttemptsAreThrottled(): void
    {
        $controller = $this->controller(new Child()->setPseudo('item-1'), limit: 2);
        $this->refusal($controller, $this->post('item-1', 'wrong'));
        $this->refusal($controller, $this->post('item-1', 'wrong'));

        $this->assertSame(new TooManyLoginAttemptsAuthenticationException(15)->getMessageKey(), $this->refusal($controller, $this->post('item-1', 'right')));
    }

    // Past the attempts allowed on a pseudo, from however many addresses, even the right password waits
    public function testTooManyAttemptsOnAPseudoAreThrottledWhateverTheAddress(): void
    {
        $controller = $this->controller(new Child()->setPseudo('item-1'), pseudoLimit: 2);
        $this->refusal($controller, $this->post('item-1', 'wrong', '192.0.2.1'));
        $this->refusal($controller, $this->post('item-1', 'wrong', '192.0.2.2'));

        $this->assertSame(new TooManyLoginAttemptsAuthenticationException(15)->getMessageKey(), $this->refusal($controller, $this->post('item-1', 'right', '192.0.2.3')));
    }

    // A site without the children's profiles answers 404
    public function testDisabledAnswersNotFound(): void
    {
        $this->expectException(NotFoundHttpException::class);
        $this->controller(null, enabled: false)->login(new Request());
    }

    // The refusal stored for the form once the request is sent back to it
    private function refusal(ChildLoginController $controller, Request $request): ?string
    {
        $response = $controller->login($request);
        $this->assertSame(Response::HTTP_SEE_OTHER, $response->getStatusCode());
        $this->assertSame('/kid-sign-in', $response->headers->get('Location'));

        return $request->getSession()->get('config_child_login')['message'] ?? null;
    }

    // A sign-in posted with the pseudo and password given
    private function post(string $pseudo, string $password, string $address = '127.0.0.1'): Request
    {
        $request = new Request(request: ['pseudo' => $pseudo, 'password' => $password, '_csrf_token' => 'token'], server: ['REMOTE_ADDR' => $address]);
        $request->setMethod('POST');
        $request->setSession(new Session(new MockArraySessionStorage()));

        return $request;
    }

    // The controller over the profile found, the password "right" alone valid
    private function controller(?Child $child, bool $enabled = true, bool $csrfValid = true, ?Security $security = null, int $limit = 5, int $pseudoLimit = 25, ?RequestStack $requestStack = null): ChildLoginController
    {
        $loader = $this->createStub(ChildProfileLoader::class);
        $loader->method('isEnabled')->willReturn($enabled);
        $loader->method('byPseudo')->willReturn($child);
        $hasher = $this->createStub(UserPasswordHasherInterface::class);
        $hasher->method('isPasswordValid')->willReturnCallback(static fn ($user, string $password): bool => 'right' === $password);
        $localizedUrl = $this->createStub(LocalizedUrlGenerator::class);
        $localizedUrl->method('path')->willReturnCallback(static fn (string $route, array $parameters = []): string => '/kid-sign-in' . ([] === $parameters ? '' : '?' . http_build_query($parameters)));
        $limiter = new RateLimiterFactory(['id' => 'child', 'policy' => 'sliding_window', 'limit' => $limit, 'interval' => '15 minutes'], new InMemoryStorage());
        $pseudoLimiter = new RateLimiterFactory(['id' => 'child_pseudo', 'policy' => 'sliding_window', 'limit' => $pseudoLimit, 'interval' => '15 minutes'], new InMemoryStorage());

        $controller = new ChildLoginController($loader, $this->createStub(LocalizedRouteNegotiator::class), $localizedUrl, new SiteLocales(['fr', 'en'], 'fr'), $security ?? $this->createStub(Security::class), new ChildAuthenticator($loader, $hasher, $this->createStub(EntityManagerInterface::class), $limiter, $pseudoLimiter), new SignUpTargetPath(new RequestStack(), $security ?? $this->createStub(Security::class)), new ChildLoginState(new RequestStack()));
        $controller->setContainer($this->createContainer(['security.csrf.token_manager' => $this->createCsrfTokenManager($csrfValid), 'security.authorization_checker' => $this->createAuthorizationChecker(false), 'request_stack' => $requestStack ?? new RequestStack(), 'router' => $this->createRouter('/login')]));

        return $controller;
    }
}
