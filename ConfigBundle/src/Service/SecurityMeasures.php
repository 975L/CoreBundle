<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Service;

use c975L\ConfigBundle\Entity\HealthCheckResult;
use c975L\ConfigBundle\Management\BackupResultRecorder;
use c975L\ConfigBundle\Management\ObservatoryHealthCheckProvider;
use c975L\ConfigBundle\Repository\HealthCheckResultRepository;

use function Symfony\Component\Clock\now;

// What the site can say of its own security, read from what the health checks last saw rather than declared: a measure nothing recorded is one the data security page stays silent on
class SecurityMeasures
{
    // A backup older than this no longer proves that any is made
    private const string BACKUP_MAX_AGE = '-31 days';

    public function __construct(
        private readonly HealthCheckResultRepository $healthCheckResultRepository,
        private readonly SiteUrlResolver $siteUrlResolver,
    ) {
    }

    // Whether a measure is seen in place, an unknown one never being
    public function has(string $measure): bool
    {
        return match ($measure) {
            'https' => str_starts_with((string) $this->siteUrlResolver->siteUrl(), 'https://'),
            'csp' => isset($this->siteDetails('security-headers')['headers']['content-security-policy']),
            'backup' => null !== $this->lastBackup(),
            'offsite-backup' => 'ok' === ($this->lastBackup()?->getDetails()['offsite']['status'] ?? null),
            'observatory' => null !== $this->observatory(),
            default => false,
        };
    }

    // The last graded scan of the Observatory, null as long as there is none
    /** @return array{grade: string, scannedAt: \DateTimeImmutable, report: string}|null */
    public function observatory(): ?array
    {
        $details = $this->siteDetails(ObservatoryHealthCheckProvider::KIND);
        $scannedAt = date_create_immutable((string) ($details['scannedAt'] ?? 'none'));
        if (!\in_array($details['grade'] ?? null, ObservatoryClient::GRADES, true) || false === $scannedAt) {
            return null;
        }

        return [
            'grade' => $details['grade'],
            'scannedAt' => $scannedAt,
            'report' => ObservatoryClient::reportUrl((string) parse_url((string) $this->siteUrlResolver->siteRoot(), \PHP_URL_HOST)),
        ];
    }

    // The last backup, null when it failed or is too old
    private function lastBackup(): ?HealthCheckResult
    {
        $backup = $this->healthCheckResultRepository->findLatestByKind(BackupResultRecorder::KIND, 1)[0] ?? null;
        $isValid = null !== $backup && HealthCheckResult::STATUS_ERROR !== $backup->getStatus() && $backup->getCheckedAt() >= now(self::BACKUP_MAX_AGE);

        return $isValid ? $backup : null;
    }

    // The details of the last row of a kind checked once for the whole site
    /** @return array<array-key, mixed> */
    private function siteDetails(string $kind): array
    {
        $url = $this->siteUrlResolver->siteRoot();

        return null === $url ? [] : $this->healthCheckResultRepository->findLatestByUrlAndKind($url, $kind)?->getDetails() ?? [];
    }
}
