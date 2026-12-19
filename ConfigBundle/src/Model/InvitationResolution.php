<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Model;

use c975L\ConfigBundle\Contract\UserInterface;

// What became of an invitation someone entered by: the account and where it arrives (the home page when null), or no account at all, the application having turned it down towards $redirect, or the link having been used meanwhile
final readonly class InvitationResolution
{
    public function __construct(
        public ?UserInterface $user = null,
        public ?string $redirect = null,
    ) {
    }
}
