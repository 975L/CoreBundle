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
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

// Creates the bootstrap back office account, shared by c975l:config:user-create and c975l:site:create so both produce the same one
class AdminUserCreator
{
    // Every back office role for the site owner; ROLE_EDITOR is explicit since no role_hierarchy is shipped, ROLE_SUPER_ADMIN alone sees "backup"
    public const OWNER_ROLES = ['ROLE_EDITOR', 'ROLE_ADMIN', 'ROLE_SUPER_ADMIN'];

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
    }

    public function exists(string $email): bool
    {
        return null !== $this->entityManager->getRepository(User::class)->findOneBy(['email' => $email]);
    }

    // Returned as Contract\UserInterface so callers need not autoload App\Entity\User; verified and enabled since no email could unlock it
    public function create(string $email, string $plainPassword, array $roles = self::OWNER_ROLES): UserInterface
    {
        $now = new \DateTime();

        $user = new User();
        $user->setEmail($email);
        $user->setPassword($this->passwordHasher->hashPassword($user, $plainPassword));
        $user->setRoles($roles);
        $user->setIsVerified(true);
        $user->setIsEnabled(true);
        $user->setCreation($now);
        $user->setModification($now);

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
    }
}
