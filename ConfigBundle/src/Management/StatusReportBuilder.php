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
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use Composer\InstalledVersions;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\Kernel;

// Builds the report of /status/report and c975l:status:dump, what the site runs and its last health checks, read-only and side-effect free
class StatusReportBuilder
{
    // Bumped whenever the payload's shape changes in a way a receiver has to care about, so a console can keep reading older sites while they are being updated
    public const VERSION = 2;

    // Caps the error rows per report, so the payload is not sized by the content; counts stay exact and issuesTruncated says the list is cut
    private const int MAX_ISSUES = 20;

    // Checker messages carried per error row: five say what to fix, the rest being more of the same on a page whoever fixes it is about to open anyway
    private const int MAX_ERRORS_PER_ISSUE = 5;

    // A validator names the cause in its first words: a longer message is cut rather than dropped, the same figure PageSpeedInsightsClient keeps of Google's
    private const int MAX_ERROR_LENGTH = 200;

    public function __construct(
        private readonly iterable $statusProviders,
        private readonly ConfigServiceInterface $configService,
        private readonly HealthCheckResultRepository $healthCheckResultRepository,
        #[Autowire(param: 'kernel.environment')]
        private readonly string $environment,
    ) {
    }

    // The whole report, as a json-serializable array
    public function build(): array
    {
        return [
            'version' => self::VERSION,
            'site' => (string) $this->configService->get('site-url'),
            'generatedAt' => new \DateTimeImmutable()->format(\DateTimeInterface::ATOM),
            'environment' => $this->environment,
            'php' => \PHP_VERSION,
            'symfony' => Kernel::VERSION,
            'packages' => $this->getPackages(),
            'dependencies' => $this->getDependencies(),
            'checks' => $this->getChecks(),
            'extra' => $this->getExtra(),
        ];
    }

    // The bundles this site runs and their versions, listed as installed rather than as the application's dependencies, which were too long to compare
    private function getPackages(): array
    {
        $packages = [];

        foreach (InstalledVersions::getInstalledPackagesByType('symfony-bundle') as $name) {
            // The framework's own bundles all carry the Symfony version, already reported as its own field
            if (str_starts_with($name, 'symfony/')) {
                continue;
            }

            $packages[$name] = InstalledVersions::getPrettyVersion($name);
        }

        ksort($packages);

        return $packages;
    }

    // Everything installed with its version, for the receiver to check for CVEs in one call; platform, replaced and provided packages are left out
    private function getDependencies(): array
    {
        $dependencies = [];

        foreach (InstalledVersions::getInstalledPackages() as $name) {
            if (!str_contains($name, '/')) {
                continue;
            }

            $version = InstalledVersions::getPrettyVersion($name);
            if (null === $version) {
                continue;
            }

            $dependencies[$name] = $version;
        }

        ksort($dependencies);

        return $dependencies;
    }

    // The last health check run as counts plus rows in error; raw $details stays behind as big and revealing, only its capped "errors" list travels
    private function getChecks(): ?array
    {
        try {
            $groups = $this->healthCheckResultRepository->countLatestPerKindAndStatus();
            // Only error rows travel, as they need acting on today; warnings still show in "counts", so a drifting site stays visible
            $errors = $this->healthCheckResultRepository->findLatestOfStatuses([HealthCheckResult::STATUS_ERROR], self::MAX_ISSUES);
        } catch (\Throwable) {
            // Without migrations the version and packages are still reported; a missing section means checks are unavailable, not that no issue was found
            return null;
        }

        $counts = array_fill_keys(HealthCheckResult::STATUSES, 0);
        $acknowledged = 0;
        $lastRunAt = null;

        foreach ($groups as $group) {
            $counts[$group['status']] += $group['count'];

            // The backups write their row every 6 hours: counted, they would keep the date fresh while the health check cron itself is dead
            if (BackupResultRecorder::KIND !== $group['kind']) {
                $lastRunAt = max($lastRunAt, $group['lastCheckedAt']);
            }

            if (HealthCheckResult::STATUS_ERROR === $group['status']) {
                $acknowledged += $group['acknowledged'];
            }
        }

        return [
            'counts' => $counts,
            // The errors among "counts" an admin declared dealt with, each issue carrying its own acknowledgedAt, so a console tells an error still to act on from a false positive already seen
            'acknowledged' => $acknowledged,
            'lastRunAt' => $lastRunAt?->format(\DateTimeInterface::ATOM),
            'issues' => array_map($this->getIssue(...), $errors),
            'issuesTruncated' => $counts[HealthCheckResult::STATUS_ERROR] > self::MAX_ISSUES,
        ];
    }

    // One row in error as it travels, with the date an admin acknowledged it when they did
    private function getIssue(HealthCheckResult $row): array
    {
        return [
            'kind' => $row->getKind(),
            'url' => $row->getUrl(),
            'summary' => $row->getSummary(),
            'errors' => $this->getErrors($row),
            'acknowledgedAt' => $row->getAcknowledgedAt()?->format(\DateTimeInterface::ATOM),
        ];
    }

    // The checker's "errors" messages, strings only and capped; none for a backup, as raw mysqldump, tar and rclone output names the database, user and host
    private function getErrors(HealthCheckResult $row): array
    {
        if (BackupResultRecorder::KIND === $row->getKind()) {
            return [];
        }

        $errors = array_values(array_filter((array) (($row->getDetails() ?? [])['errors'] ?? []), is_string(...)));

        return array_map(
            static fn (string $error): string => mb_substr($error, 0, self::MAX_ERROR_LENGTH),
            \array_slice($errors, 0, self::MAX_ERRORS_PER_ISSUE),
        );
    }

    // One section per installed StatusProvider; a throwing provider must not cost the whole report, or the site would look silent to a receiver
    private function getExtra(): \stdClass
    {
        $extra = [];

        foreach ($this->statusProviders as $provider) {
            // Resolved first so the catch never calls getStatusKey() again, which would rethrow and cost the whole report if it was the throwing call
            $key = $provider::class;

            try {
                $key = $provider->getStatusKey();
                $extra[$key] = $provider->getStatusData();
            } catch (\Throwable $e) {
                $extra[$key] = ['error' => $e->getMessage()];
            }
        }

        // Returned as an object, since a site with no provider would send "extra": [] and break a receiver reading it as a keyed structure
        return (object) $extra;
    }
}
