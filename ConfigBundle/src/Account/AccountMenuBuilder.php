<?php

/*
 * (c) 2027: 975L <contact@975l.com>
 * (c) 2027: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Account;

use c975L\ConfigBundle\Management\ProviderMerger;
use Symfony\Bundle\SecurityBundle\Security;

// Merges the menus every AccountMenuProviderInterface contributes to the navbar, keeping those the visitor has the right to open
class AccountMenuBuilder
{
    /** @param iterable<AccountMenuProviderInterface> $providers */
    public function __construct(
        private readonly iterable $providers,
        private readonly Security $security,
    ) {
    }

    // The menus of this visitor, the lowest position first, none for a guest
    /** @return list<array{label: string, translation_domain: string, role: string, links: list<array{route: string, label: string}>, position: int}> */
    public function getMenus(): array
    {
        if (null === $this->security->getUser()) {
            return [];
        }

        $menus = array_map(
            static fn (array $menu): array => $menu + ['position' => 0],
            ProviderMerger::merge($this->providers, static fn (AccountMenuProviderInterface $provider): array => $provider->getAccountMenus()),
        );
        $menus = array_values(array_filter($menus, fn (array $menu): bool => $this->security->isGranted($menu['role'])));

        usort($menus, static fn (array $a, array $b): int => $a['position'] <=> $b['position']);

        return $menus;
    }
}
