<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Management;

use c975L\ConfigBundle\Entity\HealthCheckResult;
use c975L\ConfigBundle\Repository\HealthCheckResultRepository;

// A repository answering from rows held in memory, what the report builders and the alert mailer read of it
trait LatestResultsTrait
{
    /** @param HealthCheckResult[] $rows */
    private function createLatestResults(array $rows): HealthCheckResultRepository
    {
        $repository = $this->createStub(HealthCheckResultRepository::class);
        $repository->method('findLatestOfStatuses')->willReturnCallback(
            static fn (array $statuses, ?int $limit = null): array => \array_slice(array_values(array_filter($rows, static fn (HealthCheckResult $row): bool => \in_array($row->getStatus(), $statuses, true))), 0, $limit)
        );
        $repository->method('countLatestPerKindAndStatus')->willReturn(array_map(static fn (HealthCheckResult $row): array => [
            'kind' => $row->getKind(),
            'status' => $row->getStatus(),
            'count' => 1,
            'acknowledged' => null !== $row->getAcknowledgedAt() ? 1 : 0,
            'lastCheckedAt' => \DateTimeImmutable::createFromInterface($row->getCheckedAt()),
        ], $rows));

        return $repository;
    }
}
