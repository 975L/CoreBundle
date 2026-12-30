<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Management;

use c975L\ConfigBundle\Attribute\AsHealthCheck;
use c975L\ConfigBundle\Entity\HealthCheckResult;
use c975L\ConfigBundle\Repository\HealthCheckResultRepository;
use Doctrine\DBAL\Exception as DBALException;
use Doctrine\ORM\EntityManagerInterface;

// Runs all providers and persists rows, only from the command so slow APIs never block requests
class HealthCheckRunner
{
    public function __construct(
        private readonly iterable $healthCheckProviders,
        private readonly EntityManagerInterface $entityManager,
        private readonly HealthCheckResultRepository $healthCheckResultRepository,
    ) {
    }

    // Filters by $onlyKinds and $frequency, both empty running all, returning rows persisted per kind
    public function run(array $onlyKinds = [], ?string $frequency = null): array
    {
        $counts = [];
        $exhaustiveUrls = [];

        foreach ($this->healthCheckProviders as $provider) {
            if (!$this->answersThisRun($provider, $onlyKinds, $frequency)) {
                continue;
            }

            $rows = $this->runProvider($provider);
            if (null === $rows) {
                continue;
            }

            $kind = $provider->getKind();

            // Purge collected per kind since one class may be registered per source, urls cut as setUrl() stores them
            if ($provider instanceof HealthCheckExhaustiveInterface) {
                $exhaustiveUrls[$kind] = array_merge($exhaustiveUrls[$kind] ?? [], array_map(
                    static fn (string $url): string => mb_substr($url, 0, HealthCheckResult::COLUMN_LENGTH),
                    array_column($rows, 'url')
                ));
            }

            $counts[$kind] = \count($rows);
        }

        // Same again before the write: the last provider's own http requests are just as long, and everything every provider produced would be lost on the flush below ("MySQL server has gone away")
        if (array_sum($counts) > 0 || $exhaustiveUrls) {
            $this->reconnectIfLost();
        }

        // Skips flush() when nothing was persisted, since it walks the whole UnitOfWork
        if (array_sum($counts) > 0) {
            $this->entityManager->flush();
        }

        // Drops rows of exhaustive providers no longer declared, after flush, even when a run returns nothing
        foreach ($exhaustiveUrls as $kind => $urls) {
            $this->healthCheckResultRepository->deleteByKindNotInUrls($kind, $urls);
        }

        return $counts;
    }

    // Whether this provider is one the run was narrowed to
    private function answersThisRun(object $provider, array $onlyKinds, ?string $frequency): bool
    {
        if ($onlyKinds && !\in_array($provider->getKind(), $onlyKinds, true)) {
            return false;
        }

        return !$frequency || $this->frequencyOf($provider) === $frequency;
    }

    // Returns null on a provider exception so it cannot discard or block the others' results
    private function runProvider(object $provider): ?array
    {
        $checkedAt = new \DateTime();

        // Reconnects before each provider, as a dropped connection would silently skip it
        $this->reconnectIfLost();

        try {
            $rows = $provider->runChecks();
        } catch (\Throwable) {
            return null;
        }

        foreach ($rows as $row) {
            $this->entityManager->persist($this->buildResult($provider->getKind(), $row, $checkedAt));
        }

        return $rows;
    }

    // Closes a dropped connection with a "SELECT 1" check, DBAL reconnecting lazily and pending persists kept
    private function reconnectIfLost(): void
    {
        $connection = $this->entityManager->getConnection();

        if (!$connection->isConnected()) {
            return;
        }

        try {
            $connection->executeQuery($connection->getDatabasePlatform()->getDummySelectSQL());
        } catch (DBALException) {
            $connection->close();
        }
    }

    // Cadence from the instance, then the class attribute, then weekly, read by reflection to avoid a compiler pass
    private function frequencyOf(HealthCheckProviderInterface $provider): string
    {
        if ($provider instanceof HealthCheckFrequencyAwareInterface) {
            return $provider->getFrequency();
        }

        $attributes = new \ReflectionClass($provider)->getAttributes(AsHealthCheck::class);

        return $attributes ? $attributes[0]->newInstance()->frequency : AsHealthCheck::FREQUENCY_WEEKLY;
    }

    // Turns a provider row into an entity, only url, status and summary required
    private function buildResult(string $kind, array $row, \DateTime $checkedAt): HealthCheckResult
    {
        return new HealthCheckResult()
            ->setKind($kind)
            ->setUrl($row['url'])
            ->setLabel($row['label'] ?? null)
            ->setStatus($row['status'])
            ->setSummary($row['summary'])
            ->setDetails($row['details'] ?? null)
            ->setEditUrl($row['editUrl'] ?? null)
            ->setCheckedAt($checkedAt);
    }

    // Kinds declaring HealthCheckSiteWideInterface, so other bundles can mark rows site-wide
    public function getSiteWideKinds(): array
    {
        $kinds = [];

        foreach ($this->healthCheckProviders as $provider) {
            if ($provider instanceof HealthCheckSiteWideInterface) {
                $kinds[$provider->getKind()] = true;
            }
        }

        return array_keys($kinds);
    }

    // Unique kinds in registration order, to queue one job each so failures and large ones stay separate
    public function getKinds(): array
    {
        $kinds = [];

        foreach ($this->healthCheckProviders as $provider) {
            $kinds[$provider->getKind()] = true;
        }

        return array_keys($kinds);
    }
}
