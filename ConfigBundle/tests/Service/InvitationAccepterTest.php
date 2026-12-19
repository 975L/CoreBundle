<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Service;

use App\Entity\User;
use c975L\ConfigBundle\Entity\Invitation;
use c975L\ConfigBundle\Event\UserCreatedEvent;
use c975L\ConfigBundle\Repository\InvitationRepository;
use c975L\ConfigBundle\Service\AccountApprover;
use c975L\ConfigBundle\Service\InvitationAccepter;
use c975L\ConfigBundle\Service\InvitationTargetRegistry;
use c975L\ConfigBundle\Service\OAuthUserResolver;
use c975L\ConfigBundle\Service\UserCreationNotifier;
use c975L\ConfigBundle\Tests\Fixtures\InvitationTargetStub;
use c975L\ConfigBundle\Tests\Fixtures\UserStub;
use c975L\UiBundle\Entity\FormField;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use PHPUnit\Framework\TestCase;
use Psr\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

// Who enters by an invitation, what their account becomes, and who does not
class InvitationAccepterTest extends TestCase
{
    private const array DATA = ['plainPassword' => 'Str0ng!Password', 'cgu' => true];

    private InvitationTargetStub $target;

    /** @var list<object> */
    private array $persisted = [];

    /** @var list<string> */
    private array $told = [];

    protected function setUp(): void
    {
        $this->target = new InvitationTargetStub();
    }

    // What the link offers depends on who opens it and on the account of its address
    public function testState(): void
    {
        $invitation = $this->invitation();

        $this->assertSame(InvitationAccepter::STATE_INVALID, $this->accepter()->state(null, null));
        $this->assertSame(InvitationAccepter::STATE_INVALID, $this->accepter()->state($this->invitation('-1 minute'), null));
        $this->assertSame(InvitationAccepter::STATE_ACCEPT, $this->accepter()->state($invitation, new UserStub('User@example.com')));
        $this->assertSame(InvitationAccepter::STATE_OTHER, $this->accepter()->state($invitation, new UserStub('other@example.com')));
        $this->assertSame(InvitationAccepter::STATE_REGISTER, $this->accepter()->state($invitation, null));
        $this->assertSame(InvitationAccepter::STATE_SIGN_IN, $this->accepter($this->account(true, true))->state($invitation, null));
        $this->assertSame(InvitationAccepter::STATE_DISABLED, $this->accepter($this->account(true, false))->state($invitation, null));
        $this->assertSame(InvitationAccepter::STATE_REGISTER, $this->accepter($this->account(false, false))->state($invitation, null));
        $this->assertSame(InvitationAccepter::STATE_REGISTER, $this->accepter($this->account(true, false), pending: true)->state($invitation, null));
    }

    // A new account opens confirmed and enabled with the password chosen, tied to what the invitation names, the site told and the account welcomed
    public function testRegisterOpensANewAccount(): void
    {
        $resolution = $this->accepter()->register($this->invitation(), self::DATA);

        $user = $resolution->user;
        $this->assertInstanceOf(User::class, $user);
        $this->assertSame([$user], $this->persisted);
        $this->assertSame('user@example.com', $user->getEmail());
        $this->assertSame('hashed-Str0ng!Password', $user->getPassword());
        $this->assertTrue($user->isVerified());
        $this->assertTrue($user->isEnabled());
        $this->assertSame('/catalog/item-1', $resolution->redirect);
        $this->assertSame([['item-1', $user]], $this->target->accepted);
        $this->assertSame(['notified', UserCreatedEvent::class], $this->told);
    }

    // An account never confirmed takes the password of whoever holds the mailbox, no other account being made nor announced
    public function testRegisterTakesOverAnUnconfirmedAccount(): void
    {
        $existing = $this->account(false, false)->setPassword('hashed-squatter');

        $resolution = $this->accepter($existing)->register($this->invitation(), self::DATA);

        $this->assertSame($existing, $resolution->user);
        $this->assertSame('hashed-Str0ng!Password', $existing->getPassword());
        $this->assertTrue($existing->isEnabled());
        $this->assertSame([UserCreatedEvent::class], $this->told);
    }

    // An account waiting for approval is let in by the approval itself, which welcomes it
    public function testRegisterApprovesAnAccountWaiting(): void
    {
        $this->accepter($this->account(true, false), pending: true)->register($this->invitation(), self::DATA);

        $this->assertSame(['approved'], $this->told);
    }

    // A link used meanwhile opens nothing
    public function testRegisterByALinkUsedMeanwhile(): void
    {
        $resolution = $this->accepter(claimed: false)->register($this->invitation(), self::DATA);

        $this->assertNull($resolution->user);
        $this->assertNull($resolution->redirect);
        $this->assertSame([], [...$this->persisted, ...$this->told, ...$this->target->accepted]);
    }

    // An application turning the sign-up down keeps the link usable
    public function testRegisterTurnedDownByTheApplication(): void
    {
        $repository = $this->createMock(InvitationRepository::class);
        $repository->expects($this->never())->method('claim');

        $resolution = $this->accepter(refusal: '/too-young', repository: $repository)->register($this->invitation(), self::DATA);

        $this->assertNull($resolution->user);
        $this->assertSame('/too-young', $resolution->redirect);
        $this->assertSame([], $this->persisted);
    }

    // An account in use is only tied to what the invitation names, once
    public function testAccept(): void
    {
        $user = new UserStub('user@example.com');

        $resolution = $this->accepter()->accept($this->invitation(), $user);
        $this->assertSame($user, $resolution->user);
        $this->assertSame('/catalog/item-1', $resolution->redirect);

        $this->assertNull($this->accepter(claimed: false)->accept($this->invitation(), $user)->user);
        $this->assertCount(1, $this->target->accepted);
        $this->assertSame([], $this->told);
    }

    // An invitation tied to nothing, or to a bundle that left the site, lets in all the same
    public function testAcceptWithoutATarget(): void
    {
        $user = new UserStub('user@example.com');

        foreach ([new Invitation(), new Invitation()->tieTo('shelf', 'item-1', 'Item 1')] as $invitation) {
            $resolution = $this->accepter()->accept($invitation, $user);
            $this->assertSame($user, $resolution->user);
            $this->assertNull($resolution->redirect);
        }
    }

    // The password is always asked, its field missing from the form being named rather than letting in without one
    public function testFieldsNeedThePassword(): void
    {
        $this->assertCount(1, $this->accepter()->fields());

        $this->expectException(\LogicException::class);
        $this->accepter(fields: [new FormField()->setName('cgu')])->fields();
    }

    // An invitation to item-1 of the catalog, valid until the moment given
    private function invitation(string $expiresAt = '+1 day'): Invitation
    {
        return new Invitation()->tieTo('catalog', 'item-1', 'Item 1')->setEmail('user@example.com')->setExpiresAt(new \DateTimeImmutable($expiresAt));
    }

    // An account already holding the address invited
    private function account(bool $verified, bool $enabled): User
    {
        $user = new User()->setEmail('user@example.com');
        $user->setIsVerified($verified);
        $user->setIsEnabled($enabled);

        return $user;
    }

    // The accepter over a site where the address belongs to the account given
    /** @param ?list<FormField> $fields */
    private function accepter(?User $existing = null, bool $pending = false, bool $claimed = true, ?string $refusal = null, ?array $fields = null, ?InvitationRepository $repository = null): InvitationAccepter
    {
        if (null === $repository) {
            $repository = $this->createStub(InvitationRepository::class);
            $repository->method('claim')->willReturn($claimed);
        }
        $users = $this->createStub(EntityRepository::class);
        $users->method('findOneBy')->willReturn($existing);
        $entityManager = $this->createStub(EntityManagerInterface::class);
        $entityManager->method('getRepository')->willReturn($users);
        $entityManager->method('wrapInTransaction')->willReturnCallback(static fn (callable $call): mixed => $call());
        $entityManager->method('persist')->willReturnCallback(function (object $entity): void {
            $this->persisted[] = $entity;
        });
        $hasher = $this->createStub(UserPasswordHasherInterface::class);
        $hasher->method('hashPassword')->willReturnCallback(static fn (object $user, string $plain): string => 'hashed-' . $plain);
        $resolver = $this->createStub(OAuthUserResolver::class);
        $resolver->method('signUpFields')->willReturn($fields ?? [new FormField()->setName('plainPassword')]);
        $resolver->method('prepareSignUp')->willReturn($refusal);
        $approver = $this->createStub(AccountApprover::class);
        $approver->method('isPending')->willReturn($pending);
        $approver->method('approve')->willReturnCallback(fn (): bool => [] !== $this->told = [...$this->told, 'approved']);
        $notifier = $this->createStub(UserCreationNotifier::class);
        $notifier->method('notify')->willReturnCallback(fn (): bool => [] !== $this->told = [...$this->told, 'notified']);
        $dispatcher = $this->createStub(EventDispatcherInterface::class);
        $dispatcher->method('dispatch')->willReturnCallback(function (object $event): object {
            $this->told[] = $event::class;

            return $event;
        });

        return new InvitationAccepter($repository, new InvitationTargetRegistry([$this->target]), $entityManager, $hasher, $resolver, $approver, $notifier, $dispatcher);
    }
}
