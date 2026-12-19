<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Controller;

use App\Entity\User;
use c975L\ConfigBundle\Controller\InvitationController;
use c975L\ConfigBundle\Entity\Invitation;
use c975L\ConfigBundle\Model\InvitationResolution;
use c975L\ConfigBundle\Repository\InvitationRepository;
use c975L\ConfigBundle\Service\InvitationAccepter;
use c975L\ConfigBundle\Tests\Controller\Management\ControllerContainerTestTrait;
use c975L\ConfigBundle\Tests\Fixtures\UserStub;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\RememberMeBadge;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;

// The page a link leads to: read without effect, entered by its button alone
class InvitationControllerTest extends TestCase
{
    use ControllerContainerTestTrait;

    private const array DATA = ['plainPassword' => 'Str0ng!Password'];

    private RequestStack $requestStack;

    private Session $session;

    protected function setUp(): void
    {
        [$this->requestStack, $this->session] = $this->createRequestStackWithSession();
    }

    /** @return iterable<string, array{string, int}> */
    public static function states(): iterable
    {
        yield 'to open an account' => [InvitationAccepter::STATE_REGISTER, Response::HTTP_OK];
        yield 'to accept' => [InvitationAccepter::STATE_ACCEPT, Response::HTTP_OK];
        yield 'to sign in' => [InvitationAccepter::STATE_SIGN_IN, Response::HTTP_OK];
        yield 'another account' => [InvitationAccepter::STATE_OTHER, Response::HTTP_OK];
        yield 'switched off' => [InvitationAccepter::STATE_DISABLED, Response::HTTP_OK];
        yield 'no longer valid' => [InvitationAccepter::STATE_INVALID, Response::HTTP_NOT_FOUND];
    }

    // Opened by a mail scanner as by its reader, the link changes nothing
    #[DataProvider('states')]
    public function testOpeningTheLinkChangesNothing(string $state, int $status): void
    {
        $accepter = $this->createMock(InvitationAccepter::class);
        $accepter->method('state')->willReturn($state);
        $accepter->expects($this->never())->method('register');
        $accepter->expects($this->never())->method('accept');

        $response = $this->invitation($accepter, 'GET', new UserStub());

        $this->assertSame($status, $response->getStatusCode());
        $this->assertSame('same-origin', $response->headers->get('Referrer-Policy'));
    }

    // Once in, the account is signed in through the firewall, remembered on this device, the page it was invited for kept as any sign-in does
    public function testEnteringSignsInForGood(): void
    {
        $user = new User();
        $accepter = $this->createMock(InvitationAccepter::class);
        $accepter->method('state')->willReturn(InvitationAccepter::STATE_REGISTER);
        $accepter->expects($this->once())->method('register')->with($this->isInstanceOf(Invitation::class), self::DATA)->willReturn(new InvitationResolution($user, '/catalog/item-1'));
        $security = $this->createMock(Security::class);
        $security->expects($this->once())->method('login')->willReturnCallback(function (object $account, string $authenticator, ?string $firewall, array $badges) use ($user): Response {
            $this->assertSame($user, $account);
            $this->assertInstanceOf(RememberMeBadge::class, $badges[0]);
            $this->assertTrue($badges[0]->isEnabled());

            return new RedirectResponse('/from-the-firewall');
        });

        $response = $this->invitation($accepter, 'POST', security: $security);

        $this->assertSame('/from-the-firewall', $response->headers->get('Location'));
        $this->assertSame('/catalog/item-1', $this->session->get('_security.main.target_path'));
    }

    // A password refused comes back to the form, the link still usable
    public function testARefusedFormOpensNothing(): void
    {
        $accepter = $this->createMock(InvitationAccepter::class);
        $accepter->method('state')->willReturn(InvitationAccepter::STATE_REGISTER);
        $accepter->expects($this->never())->method('register');

        $this->assertSame(Response::HTTP_UNPROCESSABLE_ENTITY, $this->invitation($accepter, 'POST', valid: false)->getStatusCode());
    }

    // A link used meanwhile answers 404, an application turning the sign-up down sends where it says, nobody being signed in
    public function testNobodyIsSignedInWithoutAnAccount(): void
    {
        $security = $this->createMock(Security::class);
        $security->expects($this->never())->method('login');

        $this->assertSame(Response::HTTP_NOT_FOUND, $this->invitation($this->entering(new InvitationResolution()), 'POST', security: $security)->getStatusCode());
        $this->assertSame('/too-young', $this->invitation($this->entering(new InvitationResolution(redirect: '/too-young')), 'POST', security: $security)->headers->get('Location'));
    }

    // The account already signed in accepts by its button, then lands where it was invited, on the home page without one
    public function testAcceptingWithAnAccount(): void
    {
        $user = new UserStub();

        $this->assertSame('/catalog/item-1', $this->invitation($this->accepting(new InvitationResolution($user, '/catalog/item-1')), 'POST', $user)->headers->get('Location'));
        $this->assertSame(['text.invitation_accepted'], $this->session->getFlashBag()->get('success'));
        $this->assertSame('/', $this->invitation($this->accepting(new InvitationResolution($user)), 'POST', $user)->headers->get('Location'));
        $this->assertSame(Response::HTTP_NOT_FOUND, $this->invitation($this->accepting(new InvitationResolution()), 'POST', $user)->getStatusCode());
    }

    // A button pressed from another site accepts nothing
    public function testAcceptingNeedsTheTokenOfThePage(): void
    {
        $accepter = $this->createMock(InvitationAccepter::class);
        $accepter->method('state')->willReturn(InvitationAccepter::STATE_ACCEPT);
        $accepter->expects($this->never())->method('accept');

        $this->assertSame(Response::HTTP_OK, $this->invitation($accepter, 'POST', new UserStub(), csrf: false)->getStatusCode());
    }

    private function entering(InvitationResolution $resolution): InvitationAccepter & Stub
    {
        $accepter = $this->createStub(InvitationAccepter::class);
        $accepter->method('state')->willReturn(InvitationAccepter::STATE_REGISTER);
        $accepter->method('register')->willReturn($resolution);

        return $accepter;
    }

    private function accepting(InvitationResolution $resolution): InvitationAccepter & Stub
    {
        $accepter = $this->createStub(InvitationAccepter::class);
        $accepter->method('state')->willReturn(InvitationAccepter::STATE_ACCEPT);
        $accepter->method('accept')->willReturn($resolution);

        return $accepter;
    }

    // The link followed by the visitor given, its form answered as told
    private function invitation(InvitationAccepter $accepter, string $method, ?UserStub $visitor = null, ?Security $security = null, bool $valid = true, bool $csrf = true): Response
    {
        $request = Request::create('/invitation/token', $method, 'POST' === $method ? ['_token' => 'token'] : []);
        $request->setSession($this->session);
        $repository = $this->createStub(InvitationRepository::class);
        $repository->method('findByToken')->willReturn(new Invitation());
        $form = $this->createStub(FormInterface::class);
        $form->method('isSubmitted')->willReturn('POST' === $method);
        $form->method('isValid')->willReturn($valid);
        $form->method('getData')->willReturn(self::DATA);
        $form->method('createView')->willReturn(new FormView());
        $formFactory = $this->createStub(FormFactoryInterface::class);
        $formFactory->method('create')->willReturn($form);
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnArgument(0);
        $tokenStorage = new TokenStorage();
        $tokenStorage->setToken(null === $visitor ? null : new UsernamePasswordToken($visitor, 'main', []));
        $twig = $this->createStub(Environment::class);
        $twig->method('render')->willReturn('page');

        $controller = new InvitationController($accepter, $translator, $security ?? $this->createStub(Security::class));
        $controller->setContainer($this->createContainer([
            'security.token_storage' => $tokenStorage,
            'security.csrf.token_manager' => $this->createCsrfTokenManager($csrf),
            'request_stack' => $this->requestStack,
            'form.factory' => $formFactory,
            'twig' => $twig,
        ]));

        return $controller->invitation(str_repeat('a', 64), $request, $repository);
    }
}
