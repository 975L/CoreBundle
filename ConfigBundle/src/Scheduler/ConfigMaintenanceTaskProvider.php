<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Scheduler;

// The commands this bundle needs run on a cadence, declared here rather than listed by every site in its own MaintenanceSchedule
class ConfigMaintenanceTaskProvider implements MaintenanceTaskProviderInterface
{
    public function getMaintenanceTasks(): array
    {
        return [
            // Sitemaps: nightly, once the day's content is in - the urls that changed going to IndexNow in the same run
            new MaintenanceTask('# #(0-2) * * *', 'c975l:sitemaps:create'),
            // Imports new AI crawlers from the community list nightly, before robots.txt is written (3-5); answer engines are never imported
            new MaintenanceTask('# #(0-2) * * *', 'c975l:seo:crawlers:update'),
            // Writes robots.txt/humans.txt/llms.txt on hours after the sitemaps', otherwise robots.txt could ship without its Sitemap: line for the day
            new MaintenanceTask('# #(3-5) * * *', 'c975l:seo:files:create'),
            // Expired session rows, nightly: PHP's own garbage collection is a dice roll the handler only prunes on, and on a managed host it can simply never come up
            new MaintenanceTask('# #(2-4) * * *', 'c975l:config:sessions-cleanup'),
            // Failed messenger rows past their retention, nightly, once the backups have had their window
            new MaintenanceTask('# #(2-4) * * *', 'c975l:config:messenger-cleanup'),
            // Recorded 404s nothing follows any more, weekly: the rows accumulate at the pace links break, which is slow enough that a nightly pass would only ever delete nothing
            new MaintenanceTask('# #(2-5) * * 2', 'c975l:config:not-found-cleanup'),
            // Activity log rows past their retention, weekly: counted in months, a day's precision changes nothing
            new MaintenanceTask('# #(2-5) * * 4', 'c975l:config:activity-log-cleanup'),
            // Inactive accounts, weekly: the limit is counted in years and the notice in weeks, a day's precision changes nothing
            new MaintenanceTask('# #(3-6) * * 3', 'c975l:config:users-cleanup'),
            // Backup: every 6 hours (DB dumped table by table, plus the files declared in "archive" mode), the archives being sent offsite in the same run
            new MaintenanceTask('# */6 * * *', 'c975l:config:backup'),
            // Mirrors the upload folders nightly on their own, being heavy; seed the first run by hand as it would block the single scheduler worker
            new MaintenanceTask('# #(1-3) * * *', 'c975l:config:backup:offsite'),
            // Weekly backup digest on its own entry, as a summary tied to a backup run only exists if that run completes, and a missing mail goes unnoticed
            new MaintenanceTask('# #(2-5) * * 1', 'c975l:config:backup:digest'),
            // Health check scheduled by cadence, never by kind list: each provider declares its own with AsHealthCheck (weekly by default), new bundles included
            new MaintenanceTask('# #(3-6) * * 0', 'c975l:health-check:run --frequency=weekly'),
            // The heavy ones apart: a gallery declares one url per photo, by far the longest run. Their day of the month is drawn too, rather than the 1st for every site
            new MaintenanceTask('# #(4-7) # * *', 'c975l:health-check:run --frequency=monthly'),
        ];
    }
}
