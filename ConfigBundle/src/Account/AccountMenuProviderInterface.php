<?php

/*
 * (c) 2027: 975L <contact@975l.com>
 * (c) 2027: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Account;

// Implement to give the signed-in visitors a right opens it to a menu of their own in the site's navbar, autoconfigured
interface AccountMenuProviderInterface
{
    // Menus with label key, translation domain, role or voter attribute, front links and position (lowest first, default 0)
    /** @return list<array{label: string, translation_domain: string, role: string, links: list<array{route: string, label: string}>, position?: int}> */
    public function getAccountMenus(): array;
}
