<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Mcp;

use c975L\ConfigBundle\Entity\Invitation;
use c975L\ConfigBundle\Mcp\InvitationTools;
use c975L\ConfigBundle\Mcp\McpGuard;
use c975L\ConfigBundle\Repository\InvitationRepository;
use c975L\ConfigBundle\Service\InvitationSender;
use c975L\ConfigBundle\Tests\Fixtures\UserStub;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;

class InvitationToolsTest extends TestCase
{
    use McpGuardTestTrait;

    // Only the administrator touches the invitations, whatever the tool
    public function testOnlyTheAdministrator(): void
    {
        $sender = $this->createMock(InvitationSender::class);
        $sender->expects($this->never())->method('send');
        $tools = $this->tools($sender, $this->guard(['site-role-editor']));

        foreach ([$tools->invitations(...), static fn () => $tools->send('user@example.com'), static fn () => $tools->resend(1), static fn () => $tools->cancel(1)] as $call) {
            $this->assertStringContainsString('may not manage the invitations', $this->refusal($call));
        }
    }

    // The list names what each is for and whether it still works, the token staying in the email
    public function testInvitations(): void
    {
        $rows = $this->tools()->invitations();

        $this->assertSame('user@example.com', $rows[0]['email']);
        $this->assertSame('Item 1', $rows[0]['subject']);
        $this->assertTrue($rows[0]['valid']);
        $this->assertStringNotContainsString('hash-1', (string) json_encode($rows));
    }

    // Sent in the name of the token's account, to an address the form would accept, for something that exists
    public function testSend(): void
    {
        $inviter = new UserStub('admin@example.com');
        $invitation = new Invitation();
        $sender = $this->createMock(InvitationSender::class);
        $sender->method('prepare')->willReturnCallback(static fn (?string $target): ?Invitation => 'shelf' === $target ? null : $invitation);
        $sender->expects($this->once())->method('send')->with($invitation)->willReturn(true);

        $this->assertSame('user@example.com', $this->tools($sender, user: $inviter)->send('User@example.com', 'catalog', 'item-1')['email']);
        $this->assertSame($inviter, $invitation->getInvitedBy());
        $this->assertStringContainsString('lead to nothing', $this->refusal(fn () => $this->tools($sender)->send('user@example.com', 'shelf', 'item-1')));
        $this->assertStringContainsString('not an address', $this->refusal(fn () => $this->tools($sender, $this->guard(violation: 'not an address'))->send('user')));
    }

    // An email that did not leave is told, an unknown invitation too
    public function testResend(): void
    {
        $sender = $this->createStub(InvitationSender::class);
        $sender->method('send')->willReturn(true, false);
        $tools = $this->tools($sender);

        $this->assertSame('user@example.com', $tools->resend(1)['email']);
        $this->assertStringContainsString('did not leave', $this->refusal(static fn () => $tools->resend(1)));
        $this->assertStringContainsString('No invitation 2', $this->refusal(static fn () => $tools->resend(2)));
    }

    // Cancelled, the invitation is deleted and its link with it
    public function testCancel(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->once())->method('remove')->with($this->isInstanceOf(Invitation::class));
        $entityManager->expects($this->once())->method('flush');

        $this->assertSame(['id' => 1], $this->tools(entityManager: $entityManager)->cancel(1));
    }

    // The tools over a site holding one invitation, of id 1
    private function tools(?InvitationSender $sender = null, ?McpGuard $guard = null, ?EntityManagerInterface $entityManager = null, ?UserStub $user = null): InvitationTools
    {
        $invitation = new Invitation()->tieTo('catalog', 'item-1', 'Item 1')->setEmail('user@example.com')->setTokenHash('hash-1');
        $repository = $this->createStub(InvitationRepository::class);
        $repository->method('findBy')->willReturn([$invitation]);
        $repository->method('find')->willReturnCallback(static fn (int $id): ?Invitation => 1 === $id ? $invitation : null);
        $security = $this->createStub(Security::class);
        $security->method('getUser')->willReturn($user);

        return new InvitationTools($guard ?? $this->guard(), $security, $repository, $sender ?? $this->createStub(InvitationSender::class), $entityManager ?? $this->createStub(EntityManagerInterface::class));
    }
}
