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

// Outcome of an invitation: the account and its landing page (home when null), or no account, turned down to $redirect or link already used
final readonly class InvitationResolution
{
    public function __construct(
        public ?UserInterface $user = null,
        public ?string $redirect = null,
    ) {
    }
}
