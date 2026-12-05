<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Listener;

use c975L\UiBundle\Service\ReportStateQueue;
use EasyCorp\Bundle\EasyAdminBundle\Event\AfterEntityPersistedEvent;
use EasyCorp\Bundle\EasyAdminBundle\Event\AfterEntityUpdatedEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

// Writes the report state chosen on a back-office screen (see ReportStateField) once EasyAdmin has stored the thing, its key then known
class ReportStateListener
{
    public function __construct(
        private readonly ReportStateQueue $queue,
    ) {
    }

    #[AsEventListener]
    public function onPersisted(AfterEntityPersistedEvent $event): void
    {
        $this->queue->flush($event->getEntityInstance());
    }

    #[AsEventListener]
    public function onUpdated(AfterEntityUpdatedEvent $event): void
    {
        $this->queue->flush($event->getEntityInstance());
    }
}
