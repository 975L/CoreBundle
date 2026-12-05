<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Listener;

use c975L\UiBundle\Listener\ReportStateListener;
use c975L\UiBundle\Service\ReportService;
use c975L\UiBundle\Service\ReportStateQueue;
use EasyCorp\Bundle\EasyAdminBundle\Event\AfterEntityPersistedEvent;
use EasyCorp\Bundle\EasyAdminBundle\Event\AfterEntityUpdatedEvent;
use PHPUnit\Framework\TestCase;

class ReportStateListenerTest extends TestCase
{
    // A thing created then a thing updated each get the state chosen for them, a new one with the id it was just given
    public function testTheQueuedStateIsWrittenOnceStored(): void
    {
        $created = new class {
            public ?int $id = null;

            public function getId(): ?int
            {
                return $this->id;
            }
        };
        $updated = new class {
            public function getSlug(): string
            {
                return 'item-1';
            }
        };
        $service = $this->createMock(ReportService::class);
        $service->expects($this->exactly(2))->method('setState')->willReturnCallback(function (string $type, string $key, ?bool $state, bool $mustBeShown): void {
            $this->assertContains([$type, $key, $state, $mustBeShown], [['catalog', '7', false, false], ['page', 'item-1', null, false]]);
        });
        $queue = new ReportStateQueue($service);
        $queue->add($created, 'catalog', 'id', false);
        $queue->add($updated, 'page', 'slug', null);
        $listener = new ReportStateListener($queue);

        $created->id = 7;
        $listener->onPersisted(new AfterEntityPersistedEvent($created));
        $listener->onUpdated(new AfterEntityUpdatedEvent($updated));
    }
}
