<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Security;

use c975L\ConfigBundle\Entity\Child;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Exclude;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

// The site's own user provider, the children's profiles added to it (see ChildUserProviderPass): a child signed in is reloaded from the session on each request and from the remember-me cookie of their device as a member is, with nothing to declare in the site's security.yaml. A profile is unknown while "child-profiles" is off or once its parent's account is switched off, which signs the child out at their next request. #[Exclude] because the pass builds one per provider decorated, its inner provider having no single implementation to autowire
#[Exclude]
class ChildUserProvider implements UserProviderInterface, PasswordUpgraderInterface
{
    /** @param UserProviderInterface<UserInterface> $inner */
    public function __construct(
        private readonly UserProviderInterface $inner,
        private readonly ChildProfileLoader $childProfileLoader,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    // A member by their identifier, else a child by their pseudo, which never holds the "@" of an address
    public function loadUserByIdentifier(string $identifier): UserInterface
    {
        try {
            return $this->inner->loadUserByIdentifier($identifier);
        } catch (UserNotFoundException $exception) {
            return $this->childProfileLoader->byPseudo($identifier) ?? throw $exception;
        }
    }

    // A child reloaded by their profile, anybody else by the site's own provider
    public function refreshUser(UserInterface $user): UserInterface
    {
        if (!$user instanceof Child) {
            return $this->inner->refreshUser($user);
        }

        return $this->childProfileLoader->byId($user->getId()) ?? throw new UserNotFoundException();
    }

    public function supportsClass(string $class): bool
    {
        return Child::class === $class || $this->inner->supportsClass($class);
    }

    // A child's hash rehashed on their profile, anybody else's by the site's own provider
    public function upgradePassword(PasswordAuthenticatedUserInterface $user, string $newHashedPassword): void
    {
        if ($user instanceof Child) {
            $user->setCode($newHashedPassword);
            $this->entityManager->flush();

            return;
        }

        if ($this->inner instanceof PasswordUpgraderInterface) {
            $this->inner->upgradePassword($user, $newHashedPassword);
        }
    }
}
