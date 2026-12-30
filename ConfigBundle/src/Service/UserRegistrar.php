<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Service;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

// Hashes and persists a registered user, sends verification and notifies the site; the scaffold's RegistrationController keeps the rest
class UserRegistrar
{
    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly EntityManagerInterface $entityManager,
        private readonly EmailVerifier $emailVerifier,
        private readonly UserCreationNotifier $userCreationNotifier,
    ) {
    }

    public function register(PasswordAuthenticatedUserInterface & UserInterface $user, string $plainPassword, string $verifyEmailRouteName, string $subject, string $to): void
    {
        // Symfony's interface only declares getPassword(), the setter living on the app's own entity (see the scaffold's User): checked rather than assumed, so a divergent entity says so instead of fataling
        if (!method_exists($user, 'setPassword')) {
            throw new \LogicException(sprintf('"%s" must declare setPassword() to be registered.', $user::class));
        }

        $user->setPassword($this->passwordHasher->hashPassword($user, $plainPassword));

        $now = new \DateTime();
        if (method_exists($user, 'setCreation')) {
            $user->setCreation($now);
        }
        if (method_exists($user, 'setModification')) {
            $user->setModification($now);
        }

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        // Both results ignored on purpose: the account exists, and an undelivered email must not fail the registration
        $this->emailVerifier->sendEmailConfirmation($verifyEmailRouteName, $user, $subject, $to);
        $this->userCreationNotifier->notify($user);
    }
}
