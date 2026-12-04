<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Account;

use c975L\ConfigBundle\Contract\UserInterface;
use c975L\ConfigBundle\Entity\Child;
use c975L\ConfigBundle\Repository\ChildRepository;
use c975L\ConfigBundle\Security\ChildProfileLoader;

// The profiles of the member's children on their page (/account), with the way to the screen managing them, and in the export of their data; nothing while the site does not offer children's profiles
class ChildrenAccountProvider implements AccountSectionProviderInterface, AccountDataProviderInterface
{
    public function __construct(
        private readonly ChildRepository $childRepository,
        private readonly ChildProfileLoader $childProfileLoader,
    ) {
    }

    // One section naming the profiles, shown even without any so that a parent finds where to create one
    public function getAccountSections(UserInterface $user): array
    {
        if (!$this->childProfileLoader->isEnabled()) {
            return [];
        }

        return [[
            'title' => 'label.children_title',
            'translation_domain' => 'config',
            'template' => '@c975LConfig/account/_children.html.twig',
            'context' => ['children' => $this->childRepository->findByParent($user)],
            'position' => 30,
        ]];
    }

    // Each profile the member follows, its pseudo, year of birth, creation and last sign-in, kept even once the feature is switched off
    public function getAccountData(UserInterface $user): array
    {
        $children = array_map(static fn (Child $child): array => [
            'pseudo' => $child->getPseudo(),
            'birthYear' => $child->getBirthYear(),
            'creation' => $child->getCreation()?->format(\DATE_ATOM),
            'lastLogin' => $child->getLastLogin()?->format(\DATE_ATOM),
        ], $this->childRepository->findByParent($user));

        return [] === $children ? [] : ['children' => $children];
    }
}
