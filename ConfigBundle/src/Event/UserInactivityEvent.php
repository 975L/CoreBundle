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

// Fired by users-cleanup before warning or anonymizing, so listeners can keep the account or name what goes with it
#[Exclude]
class UserInactivityEvent
{
    private bool $isKept = false;

    /** @var list<string> */
    private array $consequences = [];

    public function __construct(
        public readonly InactivityAwareInterface $user,
    ) {
    }

    // Keeps the account, its inactivity counted again from today
    public function keep(): void
    {
        $this->isKept = true;
    }

    public function isKept(): bool
    {
        return $this->isKept;
    }

    // Adds a sentence, already translated, on what is erased with the account
    public function addConsequence(string $consequence): void
    {
        $this->consequences[] = $consequence;
    }

    /** @return list<string> */
    public function getConsequences(): array
    {
        return $this->consequences;
    }
}
