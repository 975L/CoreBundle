<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Event;

use c975L\ConfigBundle\Contract\InactivityAwareInterface;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

// Fired after anonymization before flush, or before hard deletes, so apps unlink owned data
#[Exclude]
class UserAnonymizedEvent
{
    public function __construct(
        public readonly InactivityAwareInterface $user,
        // The address the account held before anonymize() replaced it, for what a bundle keyed by email rather than by user (stock alerts...)
        public readonly ?string $email = null,
    ) {
    }
}
