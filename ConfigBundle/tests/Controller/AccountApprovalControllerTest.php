<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Controller;

use c975L\ConfigBundle\Contract\UserInterface;
use c975L\ConfigBundle\Controller\AccountApprovalController;
use c975L\ConfigBundle\Entity\AccountApproval;
use c975L\ConfigBundle\Service\AccountApprover;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ConfigBundle\Tests\Controller\Management\ControllerContainerTestTrait;
use c975L\ConfigBundle\Tests\Fixtures\UserStub;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\IsSignatureValid;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;

// The button of the administrator's email: signed, behind the administrators' role, and saying what it did
class AccountApprovalControllerTest extends TestCase
{
    use ControllerContainerTestTrait;

    // The address cannot be made up: the signature is checked before the action runs
    public function testTheAddressIsSigned(): void
    {
        $this->assertCount(1, new \ReflectionMethod(AccountApprovalController::class, 'approve')->getAttributes(IsSignatureValid::class));
    }

    // An email passed on lets nobody in: the administrators' role is asked
    public function testOnlyAnAdministratorApproves(): void
    {
        $accountApprover = $this->createMock(AccountApprover::class);
        $accountApprover->expects($this->never())->method('approve');
        $controller = $this->createController($accountApprover, new UserStub('item-1@example.test')->withId(42), 'ROLE_EDITOR');

        $this->expectException(AccessDeniedException::class);
        $controller->approve(Request::create('/account/approve/42'), 42);
    }

    // An account deleted meanwhile is not found
    public function testAnUnknownAccountIsNotFound(): void
    {
        $this->expectException(NotFoundHttpException::class);
        $this->createController($this->createStub(AccountApprover::class), null)->approve(Request::create('/account/approve/42'), 42);
    }

    // Opening the link writes nothing: the account is named on a page whose button posts
    public function testOpeningTheLinkNamesTheAccountAndApprovesNothing(): void
    {
        $user = new UserStub('item-1@example.test')->withId(42);
        $accountApprover = $this->createApprover($user, 'Item One');
        $accountApprover->expects($this->never())->method('approve');
        $twig = $this->createMock(Environment::class);
        $twig->expects($this->once())->method('render')->with('@c975LConfig/account/approve.html.twig', ['email' => 'item-1@example.test', 'name' => 'Item One'])->willReturn('page');

        $response = $this->createController($accountApprover, $user, 'ROLE_ADMIN', ['twig' => $twig])->approve(Request::create('/account/approve/42'), 42);

        $this->assertSame('page', $response->getContent());
    }

    // A post without its token approves nothing either
    public function testAPostWithoutItsTokenApprovesNothing(): void
    {
        $user = new UserStub('item-1@example.test')->withId(42);
        $accountApprover = $this->createApprover($user);
        $accountApprover->expects($this->never())->method('approve');
        $twig = $this->createStub(Environment::class);
        $twig->method('render')->willReturn('page');

        $this->createController($accountApprover, $user, 'ROLE_ADMIN', ['twig' => $twig], false)->approve(Request::create('/account/approve/42', 'POST', ['_token' => 'forged']), 42);
    }

    // The button posted, the account is let in and the administrator told so on the dashboard, its address escaped since flashes are rendered raw
    public function testTheAccountIsApprovedAndTheAdministratorTold(): void
    {
        $user = new UserStub('<b>@example.test')->withId(42);
        $accountApprover = $this->createApprover($user);
        $accountApprover->expects($this->once())->method('approve')->with($user)->willReturn(true);
        [$requestStack, $session] = $this->createRequestStackWithSession();
        $controller = $this->createController($accountApprover, $user, 'ROLE_ADMIN', ['request_stack' => $requestStack]);

        $response = $controller->approve(Request::create('/account/approve/42', 'POST', ['_token' => 'valid']), 42);

        $this->assertSame('/management', $response->headers->get('Location'));
        $this->assertSame(['flash.account_approved|&lt;b&gt;@example.test'], $session->getFlashBag()->get('success'));
    }

    // A link opened again says the account was already let in
    public function testAnAccountAlreadyApprovedIsSaidSo(): void
    {
        $user = new UserStub('item-1@example.test')->withId(42);
        $accountApprover = $this->createStub(AccountApprover::class);
        $accountApprover->method('approval')->willReturn(new AccountApproval($user, null, new \DateTimeImmutable('2026-11-30'))->setApprovedAt(new \DateTimeImmutable('2026-12-01')));
        $accountApprover->method('approve')->willReturn(false);
        [$requestStack, $session] = $this->createRequestStackWithSession();

        $this->createController($accountApprover, $user, 'ROLE_ADMIN', ['request_stack' => $requestStack])->approve(Request::create('/account/approve/42'), 42);

        $this->assertSame(['flash.account_already_approved|item-1@example.test'], $session->getFlashBag()->get('info'));
    }

    // An approver telling the account waits, under a name
    private function createApprover(UserInterface $user, ?string $name = null): AccountApprover & MockObject
    {
        $accountApprover = $this->createMock(AccountApprover::class);
        $accountApprover->method('approval')->willReturn(new AccountApproval($user, $name, new \DateTimeImmutable('2026-11-30')));

        return $accountApprover;
    }

    /** @param array<string, object> $services */
    private function createController(AccountApprover $accountApprover, ?UserInterface $user, string $grantedRole = 'ROLE_ADMIN', array $services = [], bool $validToken = true): AccountApprovalController
    {
        $configService = $this->createStub(ConfigServiceInterface::class);
        $configService->method('get')->willReturnMap([['site-role-admin', 'ROLE_ADMIN']]);
        $repository = $this->createStub(EntityRepository::class);
        $repository->method('find')->willReturn($user);
        $entityManager = $this->createStub(EntityManagerInterface::class);
        $entityManager->method('getRepository')->willReturn($repository);
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnCallback(static fn (string $key, array $parameters): string => $key . '|' . ($parameters['%email%'] ?? ''));

        $controller = new AccountApprovalController($accountApprover, $configService, $entityManager, $translator);
        $controller->setContainer($this->createContainer($services + [
            'security.authorization_checker' => $this->createAuthorizationCheckerFor($grantedRole),
            'security.csrf.token_manager' => $this->createCsrfTokenManager($validToken),
            'router' => $this->createRouter(),
        ]));

        return $controller;
    }
}
