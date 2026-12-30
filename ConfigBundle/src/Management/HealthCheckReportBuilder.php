<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Management;

use c975L\ConfigBundle\Entity\HealthCheckResult;
use c975L\ConfigBundle\Repository\HealthCheckResultRepository;
use Symfony\Bundle\SecurityBundle\Security;

// Downloadable status report plus rows with raw details, kept off /status/report which leaves over the network
class HealthCheckReportBuilder
{
    // Bumped whenever the payload's shape changes in a way a reader has to care about
    public const VERSION = 1;

    // Only actionable rows, ok and skipped ones still counted below
    private const array REPORTED_STATUSES = [HealthCheckResult::STATUS_ERROR, HealthCheckResult::STATUS_WARNING];

    public function __construct(
        private readonly StatusReportBuilder $statusReportBuilder,
        private readonly HealthCheckResultRepository $healthCheckResultRepository,
        private readonly Security $security,
    ) {
    }

    // The whole report, as a json-serializable array
    public function build(): array
    {
        return [
            'reportVersion' => self::VERSION,
            ...$this->statusReportBuilder->build(),
            'results' => $this->getResults(),
        ];
    }

    // Every actionable row with details and no cap, since a cut report hides what to fix
    private function getResults(): array
    {
        $results = [];

        foreach ($this->healthCheckResultRepository->findLatestPerUrlAndKind() as $row) {
            if (!\in_array($row->getStatus(), self::REPORTED_STATUSES, true)) {
                continue;
            }

            $results[] = [
                'kind' => $row->getKind(),
                'url' => $row->getUrl(),
                'label' => $row->getLabel(),
                // Where the back office fixes it, so a reader goes straight from the row to the screen rather than hunting for it
                'editUrl' => $row->getEditUrl(),
                'status' => $row->getStatus(),
                'summary' => $row->getSummary(),
                'checkedAt' => $row->getCheckedAt()->format(\DateTimeInterface::ATOM),
                // Carried rather than filtered out: a row an admin declared dealt with is still a row, and whoever reads this has to know it was seen rather than wonder why it is not there
                'acknowledgedAt' => $row->getAcknowledgedAt()?->format(\DateTimeInterface::ATOM),
                'details' => $this->getDetails($row),
            ];
        }

        return $results;
    }

    // Below ROLE_SUPER_ADMIN backup errors become counts, since raw output names the database user and host
    private function getDetails(HealthCheckResult $row): ?array
    {
        $details = $row->getDetails();
        if (null === $details || BackupResultRecorder::KIND !== $row->getKind() || $this->security->isGranted('ROLE_SUPER_ADMIN')) {
            return $details;
        }

        foreach (['errors', 'warnings'] as $key) {
            if (isset($details[$key])) {
                $details[$key] = \count((array) $details[$key]);
            }
        }

        return $details;
    }
}
