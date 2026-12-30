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
use c975L\ConfigBundle\Service\ConfigServiceInterface;

// Purges old health check rows but keeps each (url, kind) latest, since backups add about 1500 rows a year
class HealthCheckRetentionPurger
{
    public const DEFAULT_RETENTION_DAYS = 90;

    public function __construct(
        private readonly HealthCheckResultRepository $healthCheckResultRepository,
        private readonly ConfigServiceInterface $configService,
    ) {
    }

    // Deletes the history older than the configured window, each check's latest row surviving whatever its age - returns how many rows went
    public function purge(): int
    {
        // Only a missing row uses the default, an emptied "int" reading 0 and meaning keep everything
        $configured = $this->configService->get('site-health-check-retention-days');
        $days = null === $configured ? self::DEFAULT_RETENTION_DAYS : (int) $configured;

        // A zero or a negative in an entry anyone can mistype means "keep everything", never "delete everything"
        if ($days <= 0) {
            return 0;
        }

        return $this->healthCheckResultRepository->deleteOlderThan(
            new \DateTimeImmutable(sprintf('-%d days', $days)),
            $this->healthCheckResultRepository->findLatestIdPerUrlAndKind(),
        );
    }
}
