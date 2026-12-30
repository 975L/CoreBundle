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

// Child profile passing to another parent before the account row goes, listeners moving its rows by id
#[Exclude]
class ChildHandedOverEvent
{
    public function __construct(
        public readonly int $childId,
        public readonly int | string $heirUserId,
    ) {
    }
}
