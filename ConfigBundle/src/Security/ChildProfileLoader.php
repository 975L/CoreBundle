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
use c975L\ConfigBundle\Repository\ChildRepository;
use c975L\ConfigBundle\Service\ConfigServiceInterface;

// The child's profile that may sign in, read the same way by the children's form (ChildLoginController) and by the provider reloading a child signed in (ChildUserProvider): none while "child-profiles" is off, nor once its parent's account is switched off
class ChildProfileLoader
{
    // Aliased: the class's own isEnabled(), the feature switch, would otherwise hide the trait's check of an account
    use EnabledAccountTrait {
        isEnabled as private isAccountEnabled;
    }

    public function __construct(
        private readonly ChildRepository $childRepository,
        private readonly ConfigServiceInterface $configService,
    ) {
    }

    // A profile by its pseudo, typed with capitals or spaces around as the child may
    public function byPseudo(string $pseudo): ?Child
    {
        $pseudo = mb_strtolower(trim($pseudo));

        return '' === $pseudo ? null : $this->load(['pseudo' => $pseudo]);
    }

    // A profile by its id, as the session holds it
    public function byId(?int $id): ?Child
    {
        return null === $id ? null : $this->load(['id' => $id]);
    }

    // Whether the site offers children's profiles at all
    public function isEnabled(): bool
    {
        return $this->configService->getBool($this->configService->get('child-profiles'));
    }

    // A profile allowed to sign in, null while the feature is off, the profile unknown or its parent's account switched off
    /** @param array<string, mixed> $criteria */
    private function load(array $criteria): ?Child
    {
        if (!$this->isEnabled()) {
            return null;
        }

        $child = $this->childRepository->findOneBy($criteria);
        $parent = $child?->getParent();

        return null !== $parent && self::isAccountEnabled($parent) ? $child : null;
    }
}
