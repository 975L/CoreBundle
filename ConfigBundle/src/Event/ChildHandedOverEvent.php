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

// Dispatched for each child's profile handed over to another of its parents as the account that created it leaves (deleted or anonymized), before that account's row goes: a site keeping rows of the child under its parent's account (progress, answers...) moves them to the heir here, or they go with the leaving account. Ids rather than entities, the rows being moved by the same plain SQL the profile was. #[Exclude] because services.yaml registers all of src/ as services
#[Exclude]
class ChildHandedOverEvent
{
    public function __construct(
        public readonly int $childId,
        public readonly int | string $heirUserId,
    ) {
    }
}
