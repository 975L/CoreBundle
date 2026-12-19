<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Service;

use App\Entity\User;
use c975L\ConfigBundle\Contract\UserInterface;
use c975L\ConfigBundle\Entity\Invitation;
use c975L\ConfigBundle\Event\UserCreatedEvent;
use c975L\ConfigBundle\Model\InvitationResolution;
use c975L\ConfigBundle\Repository\InvitationRepository;
use c975L\UiBundle\Entity\FormField;
use Doctrine\ORM\EntityManagerInterface;
use Psr\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Security\Core\User\UserInterface as SecurityUserInterface;

// Someone entering by the link of an invitation: the link reaching their mailbox alone proves the address, and the administrator who sent it vouches for them, so their account opens confirmed and approved, registrations closed or not.
//
// An account already in use is never touched, whoever holds the link: its holder signs in as usual, then accepts
class InvitationAccepter
{
    public const string STATE_INVALID = 'invalid';
    public const string STATE_REGISTER = 'register';
    public const string STATE_SIGN_IN = 'sign_in';
    public const string STATE_ACCEPT = 'accept';
    public const string STATE_OTHER = 'other';
    public const string STATE_DISABLED = 'disabled';

    private const string PASSWORD_FIELD = 'plainPassword';

    public function __construct(
        private readonly InvitationRepository $invitationRepository,
        private readonly InvitationTargetRegistry $targetRegistry,
        private readonly EntityManagerInterface $entityManager,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly OAuthUserResolver $userResolver,
        private readonly AccountApprover $accountApprover,
        private readonly UserCreationNotifier $userCreationNotifier,
        private readonly EventDispatcherInterface $eventDispatcher,
    ) {
    }

    // What the link offers whoever opens it: nothing once used or out of date, to accept for the account it was sent to, to sign in when that account is in use, to open it otherwise, an account switched off by an administrator staying so
    public function state(?Invitation $invitation, ?SecurityUserInterface $visitor): string
    {
        if (null === $invitation || !$invitation->isValid()) {
            return self::STATE_INVALID;
        }
        if (null !== $visitor) {
            return mb_strtolower($visitor->getUserIdentifier()) === $invitation->getEmail() ? self::STATE_ACCEPT : self::STATE_OTHER;
        }

        $user = $this->account($invitation);

        return match (true) {
            null === $user => self::STATE_REGISTER,
            $user->isEnabled() => self::STATE_SIGN_IN,
            $user->isVerified() && !$this->accountApprover->isPending($user) => self::STATE_DISABLED,
            default => self::STATE_REGISTER,
        };
    }

    // The fields of the "register" Form asked on the way in, the address being known: the password, the terms of use, and what the application asks of a sign-up made elsewhere
    /** @return list<FormField> */
    public function fields(): array
    {
        $fields = $this->userResolver->signUpFields(self::PASSWORD_FIELD, 'cgu');
        if (!\in_array(self::PASSWORD_FIELD, array_map(static fn (FormField $field): ?string => $field->getName(), $fields), true)) {
            throw new \LogicException(sprintf('The "register" form must keep a field named "%s"; restore it in the back-office, nobody can enter by an invitation without it.', self::PASSWORD_FIELD));
        }

        return $fields;
    }

    // The account opened with the password just chosen, replacing the one of a registration nobody confirmed, then tied to what the invitation names; for STATE_REGISTER only
    /** @param array<string, mixed> $submittedData */
    public function register(Invitation $invitation, array $submittedData): InvitationResolution
    {
        $existing = $this->account($invitation);
        $user = $existing ?? new User()->setEmail($invitation->getEmail());
        $refusal = $this->userResolver->prepareSignUp($user, $submittedData);
        if (null !== $refusal) {
            return new InvitationResolution(redirect: $refusal);
        }

        $awaitsApproval = $this->accountApprover->isPending($user);
        $password = $this->passwordHasher->hashPassword($user, (string) $submittedData[self::PASSWORD_FIELD]);
        $resolution = $this->entityManager->wrapInTransaction(function () use ($invitation, $user, $password, $awaitsApproval): InvitationResolution {
            if (!$this->invitationRepository->claim($invitation)) {
                return new InvitationResolution();
            }
            $this->open($user, $password, !$awaitsApproval);

            return new InvitationResolution($user, $this->attach($invitation, $user));
        });
        if (null !== $resolution->user) {
            $this->announce($user, null === $existing, $awaitsApproval);
        }

        return $resolution;
    }

    // The account already in use tied to what the invitation names; for STATE_ACCEPT only
    public function accept(Invitation $invitation, UserInterface $user): InvitationResolution
    {
        return $this->entityManager->wrapInTransaction(fn (): InvitationResolution => $this->invitationRepository->claim($invitation)
            ? new InvitationResolution($user, $this->attach($invitation, $user))
            : new InvitationResolution());
    }

    // The account of the address invited, none when it never registered
    private function account(Invitation $invitation): ?User
    {
        $user = $this->entityManager->getRepository(User::class)->findOneBy(['email' => $invitation->getEmail()]);

        return $user instanceof User ? $user : null;
    }

    // The account written with its id, which its target needs
    private function open(User $user, string $password, bool $enabled): void
    {
        $now = new \DateTime();
        if (null === $user->getId()) {
            $user->setCreation($now);
        }
        $user->setPassword($password);
        $user->setIsVerified(true);
        $user->setIsEnabled($enabled);
        $user->setModification($now);

        $this->entityManager->persist($user);
        $this->entityManager->flush();
    }

    // Where the target sends the account it just tied, null without one
    private function attach(Invitation $invitation, UserInterface $user): ?string
    {
        return $this->targetRegistry->get($invitation->getTarget())?->acceptInvitation((string) $invitation->getReference(), $user);
    }

    // Once the account is written for good: the site told of a new one, and the account welcomed once, by its approval when it was waiting for one
    private function announce(User $user, bool $isNew, bool $awaitsApproval): void
    {
        if ($isNew) {
            $this->userCreationNotifier->notify($user);
        }
        if ($awaitsApproval) {
            $this->accountApprover->approve($user);

            return;
        }

        $this->eventDispatcher->dispatch(new UserCreatedEvent($user));
    }
}
