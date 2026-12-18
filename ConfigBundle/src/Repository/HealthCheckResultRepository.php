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

    private const string TREND_CACHE_KEY = 'c975l_health_check_trend_';

    public function __construct(
        ManagerRegistry $registry,
        private readonly TagAwareCacheInterface $cache,
    ) {
        parent::__construct($registry, HealthCheckResult::class);
    }

    // One row per (url, kind), the most recent one only, sorted by url/kind for a stable display order - backs the "Health check" dashboard table, which shows the current state, not the full history. Bounded in SQL through findLatestIdPerUrlAndKind() rather than deduped in PHP: the history holds some thirteen runs of every page, and hydrating it whole exhausted the memory limit of /management
    public function findLatestPerUrlAndKind(): array
    {
        $ids = $this->findLatestIdPerUrlAndKind();
        if ([] === $ids) {
            return [];
        }

        return $this->createQueryBuilder('h')
            ->andWhere('h.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->orderBy('h.url', \SortDirection::Ascending)
            ->addOrderBy('h.kind', \SortDirection::Ascending)
            ->getQuery()
            ->getResult();
    }

    // How many of the latest rows of each (url, kind) stand in each status, and the latest date among them, acknowledged rows left out - what the dashboard alert reads, aggregated in SQL rather than hydrating every row and its details on each display, keyed by status
    /** @return array<string, array{count: int, lastCheckedAt: \DateTimeImmutable}> */
    public function countLatestUnacknowledgedPerStatus(): array
    {
        $latestIds = $this->getEntityManager()->createQueryBuilder()
            ->select('MAX(l.id)')
            ->from(HealthCheckResult::class, 'l')
            ->groupBy('l.url')
            ->addGroupBy('l.kind')
            ->getDQL();

        $rows = $this->createQueryBuilder('h')
            ->select('h.status AS status', 'COUNT(h.id) AS total', 'MAX(h.checkedAt) AS lastCheckedAt')
            ->andWhere('h.id IN (' . $latestIds . ')')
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

    // One row per kind for a single url, the most recent one only, sorted by kind - backs a per-page health check panel (e.g. c975l/site-bundle's Page edit screen), the same MAX(id) rule as findLatestPerUrlAndKind() but scoped to one page, bounded in SQL as the history of a page grows with every run
    // @return HealthCheckResult[]
    public function findLatestByUrl(string $url): array
    {
        $latestIds = $this->getEntityManager()->createQueryBuilder()
            ->select('MAX(l.id)')
            ->from(HealthCheckResult::class, 'l')
            ->andWhere('l.url = :url')
            ->groupBy('l.kind')
            ->getDQL();

        return $this->createQueryBuilder('h')
            ->andWhere('h.id IN (' . $latestIds . ')')
            ->setParameter('url', $url)
            ->orderBy('h.kind', \SortDirection::Ascending)
            ->getQuery()
            ->getResult();
    }

    // The most recent row of each (url, kind) among the given urls - what a check reading back what the run before it recorded needs for a whole batch at once (see ExternalLinkCheckSchedule), one query rather than one per url. Per (url, kind) and not per url alone: the same url is checked by several providers, and keeping one row per url would hand back whichever kind ran last rather than the one carrying what the caller is looking for. Deduped in PHP the same way as findLatestPerUrlAndKind(), the rows of one run's urls being exactly the small dataset retention keeps
    // @return HealthCheckResult[]
    public function findLatestPerUrlAndKindIn(array $urls): array
    {
        if (!$urls) {
            return [];
        }

        $rows = $this->createQueryBuilder('h')
            ->andWhere('h.url IN (:urls)')
            ->setParameter('urls', $urls)
            ->orderBy('h.checkedAt', \SortDirection::Descending)
            ->addOrderBy('h.id', \SortDirection::Descending)
            ->getQuery()
            ->getResult();

        $latest = [];
        foreach ($rows as $row) {
            $latest[$row->getUrl() . '|' . $row->getKind()] ??= $row;
        }

        return array_values($latest);
    }

    // The single most recent row of one (url, kind), or null if that pair was never checked - what a provider comparing a run against the one before it needs (see IntrusionHealthCheckProvider, which reads one integer out of it). Bounded in SQL rather than deduped in PHP like findLatestPerUrlAndKind(): reading one row must not hydrate a history that grows with every run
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

    // The most recent rows of a single kind, newest first - unlike findLatestPerUrlAndKind() this keeps the history rather than deduping it, so a caller can compare a run against the one before it (see BackupResultRecorder, which flags an archive that suddenly shrank, and BackupAlertProvider, which only needs the first row)
    // @return HealthCheckResult[]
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

    // Every row of a single kind recorded since a given moment, newest first - what the weekly digest reads (see BackupDigestBuilder), findLatestByKind()'s limit being a number of rows and not a period: how many runs a week holds depends on the schedule, and a window asked for in days must not be cut short by a count guessed here
    // @return HealthCheckResult[]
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

    // The id of the most recent row of each (url, kind) - what the retention purge has to keep whatever its age, those being the very rows the dashboard reads (see findLatestPerUrlAndKind()). MAX(id) rather than the row carrying MAX(checkedAt): rows are only ever appended, so a group's highest id is its latest run, and this stays one grouped query on the table the purge exists to keep small
    // @return int[]
    public function findLatestIdPerUrlAndKind(): array
    {
        return array_map(intval(...), $this->createQueryBuilder('h')
            ->select('MAX(h.id)')
            ->groupBy('h.url')
            ->addGroupBy('h.kind')
            ->getQuery()
            ->getSingleColumnResult());
    }

    // Deletes the rows checked before $limit, except those whose id is listed in $keepIds - a bulk DQL delete rather than a hydrate-then-remove loop, the rows to delete being counted in thousands and none of them of any use to the identity map afterwards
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

    // Deletes every row of one kind whose url is not in $urls - what an exhaustive provider's run leaves behind (see HealthCheckExhaustiveInterface): a url it no longer returns has nothing left to check, and its last row would otherwise stand as the dashboard's current state for good, the retention purge preserving the latest row of each (url, kind) whatever its age. An empty $urls clears the kind, that being what an exhaustive run returning nothing means. A bulk DQL delete for the same reason as deleteOlderThan(): none of these rows is of any use to the identity map afterwards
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

    // The distinct kinds having recorded at least one row since a given moment - how the Health check page tells how many of a queued run's jobs have landed (see HealthCheckRunProgress), the jobs themselves running in a Messenger worker the web request knows nothing about. A DISTINCT aggregate rather than a hydration: the answer is a handful of strings whatever the number of rows behind them, and this is polled every few seconds
    // @return string[]
    public function findKindsCheckedSince(\DateTimeInterface $since): array
    {
        return $this->createQueryBuilder('h')
            ->select('DISTINCT h.kind')
            ->andWhere('h.checkedAt >= :since')
            ->setParameter('since', $since)
            ->getQuery()
            ->getSingleColumnResult();
    }

    // Status counts (ok/warning/error) grouped by calendar day, across every kind/url - the "is our site's health improving or degrading" trend chart on the Health check page (see HealthCheckController), not a per-page breakdown. Capped to the last $maxDates distinct days so the chart stays readable as history accumulates. Aggregated in SQL rather than in PHP: the retention window holds hundreds of thousands of rows, and reading them all exhausted the memory limit. Cached until a check is recorded or removed, the aggregate still taking seconds on such a table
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

        // Only the latest run per (day, url, kind) is counted - a check re-run several times the same day (manual click + cron, or repeated testing) must not inflate that day's counts, same MAX(id) rule as findLatestIdPerUrlAndKind() applied per day. Native SQL because DQL has no DATE()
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
