<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Event;

use Symfony\Component\DependencyInjection\Attribute\Exclude;
use Symfony\Component\Security\Core\User\UserInterface;

// Fired when a visitor account becomes usable by email, OAuth or approval, not for console-created accounts
#[Exclude]
class UserCreatedEvent
{
    public function __construct(
        public readonly UserInterface $user,
    ) {
    }
}
