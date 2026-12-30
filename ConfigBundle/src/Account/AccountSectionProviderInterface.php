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

// Implement to add a section to the member's /account page, autoconfigured
interface AccountSectionProviderInterface
{
    // Member sections with title key, translation domain, template, context and position (lowest first, default 0)
    /** @return list<array{title: string, translation_domain: string, template: string, context?: array<string, mixed>, position?: int}> */
    public function getAccountSections(UserInterface $user): array;
}
