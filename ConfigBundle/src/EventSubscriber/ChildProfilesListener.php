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

// The children's profiles follow the account of the parent who created them: handed over to another parent following them, else deleted, whether the account is anonymized (its row kept, so no "CASCADE") or deleted outright (a tutorial account, the back office), UserAnonymizedEvent being dispatched before both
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
