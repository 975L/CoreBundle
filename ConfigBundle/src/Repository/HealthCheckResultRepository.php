<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Repository;

use c975L\ConfigBundle\Entity\HealthCheckResult;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\ParameterType;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\Cache\TagAwareCacheInterface;

/**
 * @extends \Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository<\c975L\ConfigBundle\Entity\HealthCheckResult>
 */
class HealthCheckResultRepository extends ServiceEntityRepository
{
    // The tag of what is cached of this table, emptied by CacheTagListener on a row written through the ORM and here on a bulk delete
    public const string CACHE_TAG = 'config_health_check_results';

    // The statuses asking for something to be done
    private const array ACTIONABLE = [HealthCheckResult::STATUS_WARNING, HealthCheckResult::STATUS_ERROR];

    private const string LATEST_IDS_CACHE_KEY = 'c975l_health_check_latest_ids';

    private const string TREND_CACHE_KEY = 'c975l_health_check_trend_';

    public function __construct(
        ManagerRegistry $registry,
        private readonly TagAwareCacheInterface $cache,
    ) {
        parent::__construct($registry, HealthCheckResult::class);
    }

    // The latest row per (url, kind), sorted for the dashboard, bounded in SQL as hydrating the whole history exhausted the memory of /management
    public function findLatestPerUrlAndKind(): array
    {
        return $this->findLatestSorted();
    }

    // The latest rows sorted by url then kind, null $urls reading them all
    /**
     * @param string[]|null $urls
     *
     * @return HealthCheckResult[]
     */
    private function findLatestSorted(?array $urls = null): array
    {
        return $this->createLatestQueryBuilder($urls)
            ->orderBy('h.url', \SortDirection::Ascending)
            ->addOrderBy('h.kind', \SortDirection::Ascending)
            ->getQuery()
            ->getResult();
    }

    // The latest row per (url, kind), ids read first from the index: with them in a subquery, MariaDB scans the whole history
    /** @param string[]|null $urls */
    private function createLatestQueryBuilder(?array $urls = null): QueryBuilder
    {
        return $this->createQueryBuilder('h')
            ->andWhere('h.id IN (:latestIds)')
            ->setParameter('latestIds', null === $urls ? $this->getCachedLatestIds() : $this->findLatestIdPerUrlAndKind($urls));
    }

    // The ids of the whole site, cached until a check is recorded or purged, as reading them goes through the whole index
    /** @return int[] */
    private function getCachedLatestIds(): array
    {
        return $this->cache->get(self::LATEST_IDS_CACHE_KEY, function (ItemInterface $item): array {
            $item->tag(self::CACHE_TAG);

            return $this->findLatestIdPerUrlAndKind();
        });
    }

    // Latest rows of each (url, kind) counted by status with their latest date, acknowledged ones excluded, aggregated in SQL for the dashboard alert
    /** @return array<string, array{count: int, lastCheckedAt: \DateTimeImmutable}> */
    public function countLatestUnacknowledgedPerStatus(): array
    {
        $rows = $this->createLatestQueryBuilder()
            ->select('h.status AS status', 'COUNT(h.id) AS total', 'MAX(h.checkedAt) AS lastCheckedAt')
            ->andWhere('h.acknowledgedAt IS NULL')
            ->groupBy('h.status')
            ->getQuery()
            ->getArrayResult();

        $counts = [];
        foreach ($rows as $row) {
            $counts[(string) $row['status']] = ['count' => (int) $row['total'], 'lastCheckedAt' => new \DateTimeImmutable((string) $row['lastCheckedAt'])];
        }

        return $counts;
    }

    // What the latest rows hold per kind, in kind order: their number, the warnings and errors among them, and the date of the last one
    /** @return array<string, array{count: int, actionable: int, lastCheckedAt: \DateTimeImmutable}> */
    public function summarizeLatestPerKind(): array
    {
        $rows = $this->createLatestQueryBuilder()
            ->select('h.kind AS kind', 'COUNT(h.id) AS total', 'SUM(CASE WHEN h.status IN (:actionable) THEN 1 ELSE 0 END) AS actionable', 'MAX(h.checkedAt) AS lastCheckedAt')
            ->setParameter('actionable', self::ACTIONABLE)
            ->groupBy('h.kind')
            ->orderBy('h.kind', \SortDirection::Ascending)
            ->getQuery()
            ->getArrayResult();

        $kinds = [];
        foreach ($rows as $row) {
            $kinds[(string) $row['kind']] = ['count' => (int) $row['total'], 'actionable' => (int) $row['actionable'], 'lastCheckedAt' => new \DateTimeImmutable((string) $row['lastCheckedAt'])];
        }

        return $kinds;
    }

    // The latest rows counted per kind and status, with the acknowledged ones among them and the date of the last one, for the reports
    /** @return list<array{kind: string, status: string, count: int, acknowledged: int, lastCheckedAt: \DateTimeImmutable}> */
    public function countLatestPerKindAndStatus(): array
    {
        $rows = $this->createLatestQueryBuilder()
            ->select('h.kind AS kind', 'h.status AS status', 'COUNT(h.id) AS total', 'COUNT(h.acknowledgedAt) AS acknowledged', 'MAX(h.checkedAt) AS lastCheckedAt')
            ->groupBy('h.kind')
            ->addGroupBy('h.status')
            ->getQuery()
            ->getArrayResult();

        return array_map(static fn (array $row): array => [
            'kind' => (string) $row['kind'],
            'status' => (string) $row['status'],
            'count' => (int) $row['total'],
            'acknowledged' => (int) $row['acknowledged'],
            'lastCheckedAt' => new \DateTimeImmutable((string) $row['lastCheckedAt']),
        ], $rows);
    }

    // The latest rows of some statuses only, by url then kind, a null $limit reading them all
    /**
     * @param string[] $statuses
     *
     * @return HealthCheckResult[]
     */
    public function findLatestOfStatuses(array $statuses, ?int $limit = null): array
    {
        return $this->createLatestQueryBuilder()
            ->andWhere('h.status IN (:statuses)')
            ->setParameter('statuses', $statuses)
            ->orderBy('h.url', \SortDirection::Ascending)
            ->addOrderBy('h.kind', \SortDirection::Ascending)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    // The latest rows of some kinds only, in the order of a batch, a null $limit reading them all
    /**
     * @param string[] $kinds
     *
     * @return HealthCheckResult[]
     */
    public function findLatestOfKinds(array $kinds, int $offset = 0, ?int $limit = null): array
    {
        return $this->findBatch($this->createLatestQueryBuilder()->andWhere('h.kind IN (:kinds)'), $kinds, $offset, $limit);
    }

    // A batch of the latest rows of every other kind
    /**
     * @param string[] $kinds
     *
     * @return HealthCheckResult[]
     */
    public function findLatestBatchExceptKinds(array $kinds, int $offset, int $limit): array
    {
        return $this->findBatch($this->createLatestQueryBuilder()->andWhere('h.kind NOT IN (:kinds)'), $kinds, $offset, $limit);
    }

    // Warnings and errors first, acknowledged or not so a dismissal moves no batch, then by url and kind
    /**
     * @param string[] $kinds
     *
     * @return HealthCheckResult[]
     */
    private function findBatch(QueryBuilder $qb, array $kinds, int $offset, ?int $limit): array
    {
        return $qb
            ->addSelect('CASE WHEN h.status IN (:actionable) THEN 0 ELSE 1 END AS HIDDEN priority')
            ->setParameter('actionable', self::ACTIONABLE)
            ->setParameter('kinds', $kinds)
            ->orderBy('priority', \SortDirection::Ascending)
            ->addOrderBy('h.url', \SortDirection::Ascending)
            ->addOrderBy('h.kind', \SortDirection::Ascending)
            ->setFirstResult($offset)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    // The latest row per kind for one url, for per-page health panels, bounded in SQL as a page's history grows with every run @return HealthCheckResult[]
    public function findLatestByUrl(string $url): array
    {
        return $this->findLatestSorted([$url]);
    }

    // Latest row per (url, kind) among the urls, bounded in SQL as the history of a large site exhausted the memory of the health check
    /** @return HealthCheckResult[] */
    public function findLatestPerUrlAndKindIn(array $urls): array
    {
        return [] === $urls ? [] : $this->findLatestSorted($urls);
    }

    // The latest row of one (url, kind) or null, to compare a run with the previous one, bounded in SQL so the growing history is never hydrated
    public function findLatestByUrlAndKind(string $url, string $kind): ?HealthCheckResult
    {
        return $this->createQueryBuilder('h')
            ->andWhere('h.url = :url')
            ->andWhere('h.kind = :kind')
            ->setParameter('url', $url)
            ->setParameter('kind', $kind)
            ->orderBy('h.checkedAt', \SortDirection::Descending)
            ->addOrderBy('h.id', \SortDirection::Descending)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    // The latest rows of one kind, newest first, history kept, so a caller can compare a run with the one before it @return HealthCheckResult[]
    public function findLatestByKind(string $kind, int $limit = 2): array
    {
        return $this->createQueryBuilder('h')
            ->andWhere('h.kind = :kind')
            ->setParameter('kind', $kind)
            ->orderBy('h.checkedAt', \SortDirection::Descending)
            ->addOrderBy('h.id', \SortDirection::Descending)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    // Every row of a kind since a moment, newest first, for the weekly digest, as a row limit could cut short a window asked in days @return HealthCheckResult[]
    public function findByKindSince(string $kind, \DateTimeInterface $since): array
    {
        return $this->createQueryBuilder('h')
            ->andWhere('h.kind = :kind')
            ->andWhere('h.checkedAt >= :since')
            ->setParameter('kind', $kind)
            ->setParameter('since', $since)
            ->orderBy('h.checkedAt', \SortDirection::Descending)
            ->addOrderBy('h.id', \SortDirection::Descending)
            ->getQuery()
            ->getResult();
    }

    // Id of the latest row per (url, kind), kept by the purge whatever its age, null $urls reading them all; MAX(id) works as rows are only appended
    /**
     * @param string[]|null $urls
     *
     * @return int[]
     */
    public function findLatestIdPerUrlAndKind(?array $urls = null): array
    {
        $qb = $this->createQueryBuilder('h')
            ->select('MAX(h.id)')
            ->groupBy('h.url')
            ->addGroupBy('h.kind');

        if (null !== $urls) {
            $qb
                ->andWhere('h.url IN (:urls)')
                ->setParameter('urls', $urls);
        }

        return array_map(intval(...), $qb->getQuery()->getSingleColumnResult());
    }

    // Bulk DQL deletes rows checked before $limit except $keepIds, as they number in thousands and are useless to the identity map
    public function deleteOlderThan(\DateTimeInterface $limit, array $keepIds = []): int
    {
        $qb = $this->createQueryBuilder('h')
            ->delete()
            ->andWhere('h.checkedAt < :limit')
            ->setParameter('limit', $limit);

        if ([] !== $keepIds) {
            $qb
                ->andWhere('h.id NOT IN (:keep)')
                ->setParameter('keep', $keepIds);
        }

        return $this->deleteInBulk($qb);
    }

    // Deletes rows of a kind whose url is not in $urls, left by an exhaustive run that would otherwise stand forever; empty $urls clears the kind
    public function deleteByKindNotInUrls(string $kind, array $urls): int
    {
        $qb = $this->createQueryBuilder('h')
            ->delete()
            ->andWhere('h.kind = :kind')
            ->setParameter('kind', $kind);

        if ([] !== $urls) {
            $qb
                ->andWhere('h.url NOT IN (:urls)')
                ->setParameter('urls', array_values(array_unique($urls)));
        }

        return $this->deleteInBulk($qb);
    }

    // Runs a bulk delete, which no Doctrine listener sees, and empties the cache when it took rows away
    private function deleteInBulk(QueryBuilder $qb): int
    {
        $deleted = (int) $qb->getQuery()->execute();
        if ($deleted > 0) {
            $this->cache->invalidateTags([self::CACHE_TAG]);
        }

        return $deleted;
    }

    // Distinct kinds recorded since a moment, to track a queued run's jobs run by Messenger; a DISTINCT aggregate as it is polled often @return string[]
    public function findKindsCheckedSince(\DateTimeInterface $since): array
    {
        return $this->createQueryBuilder('h')
            ->select('DISTINCT h.kind')
            ->andWhere('h.checkedAt >= :since')
            ->setParameter('since', $since)
            ->getQuery()
            ->getSingleColumnResult();
    }

    // Status counts per day across all checks for the trend chart, capped to $maxDates, aggregated in SQL to spare memory and cached until a check changes
    public function findStatusCountsByDate(int $maxDates = 12): array
    {
        return $this->cache->get(self::TREND_CACHE_KEY . $maxDates, function (ItemInterface $item) use ($maxDates): array {
            $item->tag(self::CACHE_TAG);

            return $this->countStatusesByDate($maxDates);
        });
    }

    // The counts findStatusCountsByDate() caches
    private function countStatusesByDate(int $maxDates): array
    {
        $firstDay = $this->findFirstOfLastDays($maxDates);
        $rows = [];

        // Only the latest run per (day, url, kind) counts so re-runs don't inflate a day; native SQL because DQL has no DATE()
        if (null !== $firstDay) {
            $table = $this->getClassMetadata()->getTableName();
            $rows = $this->getEntityManager()->getConnection()->fetchAllAssociative(
                "SELECT DATE(h.checked_at) AS day, h.status, COUNT(*) AS total
                FROM {$table} h
                INNER JOIN (SELECT MAX(id) AS id FROM {$table} WHERE checked_at >= :firstDay GROUP BY DATE(checked_at), url, kind) latest ON latest.id = h.id
                GROUP BY day, h.status
                ORDER BY day ASC",
                ['firstDay' => $firstDay]
            );
        }

        $byDate = [];
        foreach ($rows as $row) {
            $byDate[$row['day']][$row['status']] = (int) $row['total'];
        }

        $dates = array_keys($byDate);

        $series = [HealthCheckResult::STATUS_OK => [], HealthCheckResult::STATUS_WARNING => [], HealthCheckResult::STATUS_ERROR => []];
        foreach ($dates as $date) {
            foreach ($series as $status => &$values) {
                $values[] = $byDate[$date][$status] ?? 0;
            }
        }

        return ['dates' => $dates, 'series' => $series];
    }

    // The oldest of the last $maxDates days having recorded a check, null on an empty table - a number of days holding rows and not a period, the checks of a site running daily, weekly or monthly
    private function findFirstOfLastDays(int $maxDates): ?string
    {
        $table = $this->getClassMetadata()->getTableName();
        $day = $this->getEntityManager()->getConnection()->fetchOne(
            "SELECT MIN(day) FROM (SELECT DISTINCT DATE(checked_at) AS day FROM {$table} ORDER BY day DESC LIMIT :maxDates) days",
            ['maxDates' => $maxDates],
            ['maxDates' => ParameterType::INTEGER]
        );

        return \is_string($day) ? $day : null;
    }
}
