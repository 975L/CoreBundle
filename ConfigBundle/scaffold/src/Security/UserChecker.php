<?php

namespace App\Security;

use App\Entity\User;
use c975L\ConfigBundle\Service\AccountApprover;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Core\Exception\DisabledException;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

class UserChecker implements UserCheckerInterface
{
    public function __construct(
        private readonly AccountApprover $accountApprover,
    ) {
    }

    // Refuses login before the password is even checked if the account isn't enabled yet (set to true by EmailVerifier once the user confirms their email, or by AccountApprover once an administrator lets it in, see User::isEnabled)
    public function checkPreAuth(UserInterface $user): void
    {
        if ($user instanceof User && !$user->isEnabled()) {
            // A confirmed address still waiting for an administrator is told so, rather than "disabled", which reads as a refusal
            if ($user->isVerified() && $this->accountApprover->isPending($user)) {
                throw new CustomUserMessageAccountStatusException('Your account is waiting for an administrator to approve it.');
            }

            throw new DisabledException();
        }
    }

    public function checkPostAuth(UserInterface $user, ?\Symfony\Component\Security\Core\Authentication\Token\TokenInterface $token = null): void
    {
    }
}
