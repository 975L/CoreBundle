<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Management;

use c975L\ConfigBundle\Repository\HealthCheckResultRepository;
use Symfony\Component\Clock\ClockInterface;

// Internal links checked every run, external ones less often to avoid hammering hosts into blocking our IP
class ExternalLinkCheckSchedule
{
    // External verdicts are reused for a month, as dead external links are not urgent and a blocked IP is worse
    public const int INTERVAL_DAYS = 30;

    // Details key dating the last real external link check, written every run
    public const string CHECKED_AT_KEY = 'externalLinksCheckedAt';

    public function __construct(
        private readonly HealthCheckResultRepository $healthCheckResultRepository,
        private readonly ClockInterface $clock,
    ) {
    }

    // The addresses one row reports as unreachable, keyed by url so a link named by several pages is counted once @return array<string, true>
    private function brokenLinksOf(array $details): array
    {
        $broken = [];

        foreach ($details['brokenExternalLinks'] ?? [] as $link) {
            if (isset($link['url'])) {
                $broken[$link['url']] = true;
            }
        }

        return $broken;
    }

    // Returns 'due', 'checkedAt' and 'broken', keeping the old date when skipped so monthly does not become weekly
    public function decide(array $urls): array
    {
        $checkedAt = null;
        $broken = [];

        // Every kind that checked these urls, not one row per url: only the rows of a check that really called the links carry the date, and another provider's row on the same url would otherwise hide it
        foreach ($this->healthCheckResultRepository->findLatestPerUrlAndKindIn($urls) as $result) {
            $details = $result->getDetails() ?? [];
            $rowCheckedAt = $details[self::CHECKED_AT_KEY] ?? null;
            if (!\is_string($rowCheckedAt)) {
                continue;
            }

            // The most recent date of the batch decides for the whole batch: the pages of one run are checked together and their dates only ever drift apart by the runs that failed halfway
            $checkedAt = null === $checkedAt ? $rowCheckedAt : max($checkedAt, $rowCheckedAt);
            $broken += $this->brokenLinksOf($details);
        }

        $now = $this->clock->now();
        $due = null === $checkedAt || $checkedAt < $now->modify('-' . self::INTERVAL_DAYS . ' days')->format(\DATE_ATOM);

        return [
            'due' => $due,
            'checkedAt' => $due ? $now->format(\DATE_ATOM) : $checkedAt,
            // Nothing to carry back on a run that calls the links itself - it produces its own verdicts
            'broken' => $due ? [] : $broken,
        ];
    }
}
