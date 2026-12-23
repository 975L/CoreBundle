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

// Dispatched by c975l:config:users-cleanup before it warns or anonymizes an unused account: a listener keeps the account (a running subscription...), or says what goes with it, which the warning email then names. #[Exclude] for the same reason as UserAnonymizedEvent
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
