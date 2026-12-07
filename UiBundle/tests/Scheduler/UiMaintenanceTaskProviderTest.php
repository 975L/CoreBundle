<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Scheduler;

use c975L\ConfigBundle\Scheduler\MaintenanceTask;
use c975L\UiBundle\Scheduler\UiMaintenanceTaskProvider;
use PHPUnit\Framework\TestCase;

class UiMaintenanceTaskProviderTest extends TestCase
{
    // The site search index, the reports' purge and the sender denylist, each once
    public function testItDeclaresThisBundlesOwnCommandsOnce(): void
    {
        $commands = array_map(static fn (MaintenanceTask $task): string => $task->command, new UiMaintenanceTaskProvider()->getMaintenanceTasks());

        $this->assertContains('c975l:ui:ai-search:index', $commands);
        $this->assertContains('c975l:ui:report:purge', $commands);
        $this->assertContains('c975l:ui:sender-denylist:update', $commands);
        $this->assertSame($commands, array_unique($commands));
    }
}
