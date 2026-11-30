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

// Dispatched once an administrator lets an account in, on a site whose registrations are approved one by one (AccountApprover) - for an app tying the new member to what is theirs. #[Exclude] because services.yaml registers all of src/ as services, and an event carrying a user can't be autowired
#[Exclude]
class UserApprovedEvent
{
    public function __construct(
        public readonly UserInterface $user,
    ) {
    }
}
