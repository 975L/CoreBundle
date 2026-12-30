<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Contract;

use Symfony\Component\Security\Core\User\UserInterface;

// Implement on the register action to ask fields Google or Apple cannot, before the account is created
interface OAuthSignUpInterface
{
    // The names of the "register" Form's fields asked before the account is created, empty for none
    /** @return list<string> */
    public function getOAuthFieldNames(): array;

    // Fills the account about to be created from what was answered, or returns where to send the visitor instead, nothing being created then
    /** @param array<string, mixed> $submittedData */
    public function prepareOAuthUser(UserInterface $user, array $submittedData): ?string;
}
