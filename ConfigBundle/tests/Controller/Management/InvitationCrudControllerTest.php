<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Controller\Management;

use c975L\ConfigBundle\Controller\Management\InvitationCrudController;
use c975L\ConfigBundle\Entity\Invitation;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ConfigBundle\Service\InvitationSender;
use c975L\ConfigBundle\Tests\Fixtures\UserStub;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGeneratorInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Contracts\Translation\TranslatorInterface;

class InvitationCrudControllerTest extends TestCase
{
    use ControllerContainerTestTrait;

    private UserStub $user;

    private Session $session;

    protected function setUp(): void
    {
        $this->user = new UserStub('admin@example.com');
    }

    // Tied to what another bundle's screen named in the address, in the name of the administrator
    public function testCreateEntityReadsTheAddress(): void
    {
        $sender = $this->createMock(InvitationSender::class);
        $sender->expects($this->once())->method('prepare')->with('catalog', 'item-1')->willReturn(new Invitation());

        $this->assertSame($this->user, $this->controller($sender, '/?target=catalog&reference=item-1')->createEntity(Invitation::class)->getInvitedBy());
    }

    // An address leading to nothing makes no invitation
    public function testCreateEntityRefusesWhatLeadsToNothing(): void
    {
        $sender = $this->createStub(InvitationSender::class);
        $sender->method('prepare')->willReturn(null);

        $this->expectException(NotFoundHttpException::class);
        $this->controller($sender, '/?target=shelf')->createEntity(Invitation::class);
    }

    // Mailed as it is saved, the administrator told whether the email left, the address escaped
    public function testPersistEntitySends(): void
    {
        $sender = $this->createMock(InvitationSender::class);
        $sender->expects($this->exactly(2))->method('send')->willReturn(true, false);
        $controller = $this->controller($sender);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->never())->method('persist');

        $controller->persistEntity($entityManager, new Invitation()->setEmail('<b>@example.com'));
        $controller->persistEntity($entityManager, new Invitation()->setEmail('user@example.com'));

        $this->assertSame(['flash.invitation_sent &lt;b&gt;@example.com'], $this->session->getFlashBag()->get('success'));
        $this->assertSame(['flash.invitation_not_sent user@example.com'], $this->session->getFlashBag()->get('danger'));
    }

    // Every action asks the administrator, an invitation being made or deleted, never edited
    public function testActions(): void
    {
        $actions = $this->controller($this->createStub(InvitationSender::class))->configureActions(
            Actions::new()->add(Crud::PAGE_INDEX, Action::NEW)->add(Crud::PAGE_NEW, Action::SAVE_AND_RETURN)->add(Crud::PAGE_NEW, Action::SAVE_AND_ADD_ANOTHER)
        )->getAsDto(Crud::PAGE_INDEX);

        foreach ([Action::INDEX, Action::NEW, Action::DELETE, 'resend'] as $action) {
            $this->assertSame('ROLE_ADMIN', $actions->getActionPermissions()[$action]);
        }
        $this->assertSame([Action::EDIT, Action::DETAIL], $actions->getDisabledActions());
    }

    // The controller signed in as the administrator, on the address given
    private function controller(InvitationSender $sender, string $uri = '/'): InvitationCrudController
    {
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnCallback(static fn (string $id, array $parameters): string => $id . ' ' . ($parameters['%email%'] ?? ''));
        $configService = $this->createStub(ConfigServiceInterface::class);
        $configService->method('get')->willReturn('ROLE_ADMIN');
        $tokenStorage = new TokenStorage();
        $tokenStorage->setToken(new UsernamePasswordToken($this->user, 'main', []));
        [$requestStack, $this->session] = $this->createRequestStackWithSession();
        $request = Request::create($uri);
        $request->setSession($this->session);
        $requestStack->push($request);

        $controller = new InvitationCrudController($configService, $sender, $translator, $this->createStub(AdminUrlGeneratorInterface::class), $this->createCsrfTokenManager(true));
        $controller->setContainer($this->createContainer(['security.token_storage' => $tokenStorage, 'request_stack' => $requestStack]));

        return $controller;
    }
}
