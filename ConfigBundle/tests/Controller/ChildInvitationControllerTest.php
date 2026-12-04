<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Controller;

use c975L\ConfigBundle\Controller\ChildInvitationController;
use c975L\ConfigBundle\Entity\Child;
use c975L\ConfigBundle\Entity\ChildInvitation;
use c975L\ConfigBundle\Repository\ChildInvitationRepository;
use c975L\ConfigBundle\Repository\ChildRepository;
use c975L\ConfigBundle\Security\ChildProfileLoader;
use c975L\ConfigBundle\Service\ChildInvitationService;
use c975L\ConfigBundle\Service\LocalizedUrlGenerator;
use c975L\ConfigBundle\Tests\Controller\Management\ControllerContainerTestTrait;
use c975L\ConfigBundle\Tests\Fixtures\UserStub;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\RateLimiter\Storage\InMemoryStorage;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Validator\Validation;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;

// Inviting another parent and accepting an invitation, run on their own, the invitation service stubbed
class ChildInvitationControllerTest extends TestCase
{
    use ControllerContainerTestTrait;

    private RequestStack $requestStack;
    private Session $session;

    // One session for every call of a test, so that its flashes are read after each
    protected function setUp(): void
    {
        [$this->requestStack, $this->session] = $this->createRequestStackWithSession();
    }

    // An address well formed and not the parent's own is invited
    public function testInvite(): void
    {
        $service = $this->createMock(ChildInvitationService::class);
        $service->expects($this->once())->method('invite');

        $this->invite($service, 'other@example.com');

        $this->assertSame(['text.child_invited'], $this->session->getFlashBag()->get('success'));
    }

    // A malformed address or the parent's own is refused, as is any invitation past those of a day
    public function testInviteRefusals(): void
    {
        $service = $this->createMock(ChildInvitationService::class);
        $service->expects($this->never())->method('invite');

        $this->invite($service, 'not-an-address');
        $this->assertSame(['text.child_invite_invalid'], $this->session->getFlashBag()->get('danger'));
        $this->invite($service, 'PARENT@example.com');
        $this->assertSame(['text.child_invite_invalid'], $this->session->getFlashBag()->get('danger'));
        $this->invite($service, 'other@example.com', limit: 0);
        $this->assertSame(['text.child_invite_limit'], $this->session->getFlashBag()->get('danger'));
    }

    // A valid invitation confirmed attaches the profile to the account
    public function testAcceptValidInvitation(): void
    {
        $service = $this->createMock(ChildInvitationService::class);
        $service->method('state')->willReturn(ChildInvitationService::STATE_VALID);
        $service->expects($this->once())->method('accept');
        $request = new Request(request: ['_token' => 'token']);
        $request->setMethod('POST');

        $response = $this->controller($service)->invitation(str_repeat('a', 64), $request, $this->invitations(new ChildInvitation()->setChild(new Child()->setPseudo('item-1'))));

        $this->assertSame('/account/children', $response->headers->get('Location'));
    }

    // A link no longer valid answers 404, accepting nothing
    public function testInvalidInvitationAnswersNotFound(): void
    {
        $service = $this->createMock(ChildInvitationService::class);
        $service->method('state')->willReturn(ChildInvitationService::STATE_INVALID);
        $service->expects($this->never())->method('accept');
        $request = new Request(request: ['_token' => 'token']);
        $request->setMethod('POST');

        $response = $this->controller($service)->invitation(str_repeat('a', 64), $request, $this->invitations(null));

        $this->assertSame(Response::HTTP_NOT_FOUND, $response->getStatusCode());
    }

    // An invitation posted to the address given, the parent's profile found
    private function invite(ChildInvitationService $service, string $email, int $limit = 10): void
    {
        $request = new Request(request: ['email' => $email, '_token' => 'token']);
        $request->setMethod('POST');
        $repository = $this->createStub(ChildRepository::class);
        $repository->method('findOneByParentAndPseudo')->willReturn(new Child()->setPseudo('item-1'));
        $limiter = new RateLimiterFactory(['id' => 'invitation', 'policy' => 'sliding_window', 'limit' => max(1, $limit), 'interval' => '1 day'], new InMemoryStorage());
        if (0 === $limit) {
            $limiter->create('user-')->consume();
        }

        $this->controller($service)->invite('item-1', $request, $repository, Validation::createValidator(), $limiter);
    }

    private function invitations(?ChildInvitation $invitation): ChildInvitationRepository
    {
        $repository = $this->createStub(ChildInvitationRepository::class);
        $repository->method('findByToken')->willReturn($invitation);

        return $repository;
    }

    // The controller for the parent signed in, its flashes kept in the session
    private function controller(ChildInvitationService $service): ChildInvitationController
    {
        $loader = $this->createStub(ChildProfileLoader::class);
        $loader->method('isEnabled')->willReturn(true);
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnArgument(0);
        $localizedUrl = $this->createStub(LocalizedUrlGenerator::class);
        $localizedUrl->method('path')->willReturn('/account/children');
        $user = new UserStub('parent@example.com');
        $tokenStorage = new TokenStorage();
        $tokenStorage->setToken(new UsernamePasswordToken($user, 'main', $user->getRoles()));
        $twig = $this->createStub(Environment::class);
        $twig->method('render')->willReturn('page');

        $controller = new ChildInvitationController($loader, $service, $translator, $localizedUrl);
        $controller->setContainer($this->createContainer([
            'security.token_storage' => $tokenStorage,
            'security.csrf.token_manager' => $this->createCsrfTokenManager(true),
            'request_stack' => $this->requestStack,
            'twig' => $twig,
        ]));

        return $controller;
    }
}
