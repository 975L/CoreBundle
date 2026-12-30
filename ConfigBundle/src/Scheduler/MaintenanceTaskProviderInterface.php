<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Scheduler;

// Implement to have your bundle's commands scheduled by the site without editing its MaintenanceSchedule, collected by MaintenanceScheduleBuilder
interface MaintenanceTaskProviderInterface
{
    // The commands to run and how often, [] when there's nothing to schedule.
    /** @return list<MaintenanceTask> */
    public function getMaintenanceTasks(): array;
}
