<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\EventSubscriber;

use c975L\ConfigBundle\Event\UserAnonymizedEvent;
use c975L\ConfigBundle\Service\ChildHandOver;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

// Hands child profiles to another parent or deletes them, on anonymization or deletion, both firing the event
class ChildProfilesListener
{
    public function __construct(private readonly ChildHandOver $childHandOver)
    {
    }

    // Deletes the profiles of the account leaving, once those another parent follows are handed over
    #[AsEventListener]
    public function onUserAnonymized(UserAnonymizedEvent $event): void
    {
        $this->childHandOver->removeForParent($event->user);
    }
}
