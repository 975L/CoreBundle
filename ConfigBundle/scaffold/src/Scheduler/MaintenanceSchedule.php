<?php

namespace App\Scheduler;

use c975L\ConfigBundle\Scheduler\MaintenanceScheduleBuilder;
use Symfony\Component\Scheduler\Attribute\AsSchedule;
use Symfony\Component\Scheduler\Schedule;
use Symfony\Component\Scheduler\ScheduleProviderInterface;
use Symfony\Contracts\Cache\CacheInterface;

#[AsSchedule('site')]
class MaintenanceSchedule implements ScheduleProviderInterface
{
    public function __construct(
        private readonly MaintenanceScheduleBuilder $builder,
        private readonly CacheInterface $cache,
    ) {
    }

    public function getSchedule(): Schedule
    {
        // Bundles declare their own tasks, dropped via addTasks(), only the last missed run replayed after an outage
        $schedule = $this->builder->addTasks(
            new Schedule()->stateful($this->cache)->processOnlyLastMissedRun(true)
        );

        // This site's own commands go here, spread like the others with ConfigBundle's ScheduleSpreader, or on a fixed time with a plain RecurringMessage::cron()
        return $schedule;
    }
}
