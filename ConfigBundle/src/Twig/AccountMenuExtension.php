<?php

/*
 * (c) 2027: 975L <contact@975l.com>
 * (c) 2027: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Twig;

use c975L\ConfigBundle\Account\AccountMenuBuilder;
use Twig\Attribute\AsTwigFunction;

// Hands a navbar the menus the bundles and the site open to the signed-in visitor
class AccountMenuExtension
{
    public function __construct(private readonly AccountMenuBuilder $accountMenuBuilder)
    {
    }

    /** @return list<array{label: string, translation_domain: string, role: string, links: list<array{route: string, label: string}>, position: int}> */
    #[AsTwigFunction('account_menus')]
    public function accountMenus(): array
    {
        return $this->accountMenuBuilder->getMenus();
    }
}
