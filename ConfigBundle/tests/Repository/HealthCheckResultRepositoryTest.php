<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Repository;

use c975L\ConfigBundle\Entity\HealthCheckResult;
use c975L\ConfigBundle\Repository\HealthCheckResultRepository;
use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\ORMSetup;
use Doctrine\ORM\Query;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\SchemaTool;
use Doctrine\Persistence\ManagerRegistry;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Adapter\TagAwareAdapter;

// What findLatestPerUrlAndKindIn() answers for: the row a run reads back for each (url, kind) of a whole batch of urls, in one query (see ExternalLinkCheckSchedule)
class HealthCheckResultRepositoryTest extends TestCase
{
    #[AllowMockObjectsWithoutExpectations]
    public function testFindLatestPerUrlAndKindInKeepsTheMostRecentRowOfEachPair(): void
    {
        $latest = $this->row('/a', 'urls-site', '2026-08-25');
        $older = $this->row('/a', 'urls-site', '2026-07-25');

        $found = $this->find(['/a'], [$latest, $older]);

        $this->assertSame([$latest], $found);
    }

    #[AllowMockObjectsWithoutExpectations]
    public function testFindLatestPerUrlAndKindInTellsTwoKindsOfTheSameUrlApart(): void
    {
        $quality = $this->row('/a', 'urls-site', '2026-08-25');
        $headers = $this->row('/a', 'security-headers', '2026-08-24');

        $found = $this->find(['/a'], [$quality, $headers]);

        // Both kept: the same url is checked by several providers, and only one of them carries what the caller is looking for
        $this->assertSame([$quality, $headers], $found);
    }

    #[AllowMockObjectsWithoutExpectations]
    public function testFindLatestPerUrlAndKindInAsksForEveryUrlAtOnce(): void
    {
        $asked = [];
        $this->find(['/a', '/b'], [], $asked);

        $this->assertSame([['/a', '/b']], $asked);
    }

    // The dashboard alert's aggregate, run on a real SQLite database: the latest row of each (url, kind) counted per status, acknowledged rows and older runs left out
    #[RequiresPhpExtension('pdo_sqlite')]
    public function testCountLatestUnacknowledgedPerStatusCountsTheLatestRowsOnly(): void
    {
        $entityManager = $this->createEntityManager();
        $rows = [
            $this->row('/a', 'urls-site', '2026-08-01')->setStatus(HealthCheckResult::STATUS_OK),
            $this->row('/a', 'urls-site', '2026-08-25')->setStatus(HealthCheckResult::STATUS_ERROR),
            $this->row('/b', 'urls-site', '2026-08-24')->setStatus(HealthCheckResult::STATUS_ERROR)->setAcknowledgedAt(new \DateTime('2026-08-26')),
            $this->row('/c', 'urls-site', '2026-08-20')->setStatus(HealthCheckResult::STATUS_WARNING),
            $this->row('/c', 'security-headers', '2026-08-23')->setStatus(HealthCheckResult::STATUS_WARNING),
        ];
        foreach ($rows as $row) {
            $entityManager->persist($row);
        }
        $entityManager->flush();

        $registry = $this->createStub(ManagerRegistry::class);
        $registry->method('getManagerForClass')->willReturn($entityManager);
        $counts = new HealthCheckResultRepository($registry, $this->cache())->countLatestUnacknowledgedPerStatus();

        $this->assertSame([HealthCheckResult::STATUS_ERROR, HealthCheckResult::STATUS_WARNING], array_keys($counts));
        $this->assertSame(1, $counts[HealthCheckResult::STATUS_ERROR]['count']);
        $this->assertSame('2026-08-25', $counts[HealthCheckResult::STATUS_ERROR]['lastCheckedAt']->format('Y-m-d'));
        $this->assertSame(2, $counts[HealthCheckResult::STATUS_WARNING]['count']);
        $this->assertSame('2026-08-23', $counts[HealthCheckResult::STATUS_WARNING]['lastCheckedAt']->format('Y-m-d'));
    }

    // The panel of one page, run on a real SQLite database: the latest row of each kind, sorted by kind, the older runs and the other pages left out
    #[RequiresPhpExtension('pdo_sqlite')]
    public function testFindLatestByUrlKeepsTheLatestRowOfEachKind(): void
    {
        $entityManager = $this->createEntityManager();
        $older = $this->row('/a', 'urls-site', '2026-08-01');
        $latest = $this->row('/a', 'urls-site', '2026-08-25');
        $headers = $this->row('/a', 'security-headers', '2026-08-24');
        $otherPage = $this->row('/b', 'urls-site', '2026-08-26');
        foreach ([$older, $latest, $headers, $otherPage] as $row) {
            $entityManager->persist($row);
        }
        $entityManager->flush();

        $registry = $this->createStub(ManagerRegistry::class);
        $registry->method('getManagerForClass')->willReturn($entityManager);
        $repository = new HealthCheckResultRepository($registry, $this->cache());

        $this->assertSame([$headers, $latest], $repository->findLatestByUrl('/a'));
        $this->assertSame([], $repository->findLatestByUrl('/c'));
    }

    // The trend chart, run on a real SQLite database: the last days holding a check whatever the gap between them, a check run twice the same day counted once
    #[RequiresPhpExtension('pdo_sqlite')]
    public function testFindStatusCountsByDateKeepsTheLastDaysHoldingACheck(): void
    {
        $entityManager = $this->createEntityManager();
        $rows = [
            $this->row('/a', 'urls-site', '2026-06-01 10:00:00'),
            $this->row('/a', 'urls-site', '2026-07-01 00:00:00')->setStatus(HealthCheckResult::STATUS_WARNING),
            $this->row('/a', 'urls-site', '2026-08-25 08:00:00')->setStatus(HealthCheckResult::STATUS_ERROR),
            $this->row('/a', 'urls-site', '2026-08-25 23:59:59'),
            $this->row('/b', 'urls-site', '2026-08-25 09:00:00'),
        ];
        foreach ($rows as $row) {
            $entityManager->persist($row);
        }
        $entityManager->flush();

        $registry = $this->createStub(ManagerRegistry::class);
        $registry->method('getManagerForClass')->willReturn($entityManager);
        $repository = new HealthCheckResultRepository($registry, $this->cache());

        $this->assertSame([
            'dates' => ['2026-07-01', '2026-08-25'],
            'series' => [HealthCheckResult::STATUS_OK => [0, 2], HealthCheckResult::STATUS_WARNING => [1, 0], HealthCheckResult::STATUS_ERROR => [0, 0]],
        ], $repository->findStatusCountsByDate(2));
        $this->assertSame(['2026-06-01', '2026-07-01', '2026-08-25'], $repository->findStatusCountsByDate()['dates']);
    }

    // A site never checked yet draws an empty chart
    #[RequiresPhpExtension('pdo_sqlite')]
    public function testFindStatusCountsByDateIsEmptyWithoutAnyCheck(): void
    {
        $registry = $this->createStub(ManagerRegistry::class);
        $registry->method('getManagerForClass')->willReturn($this->createEntityManager());

        $this->assertSame([], new HealthCheckResultRepository($registry, $this->cache())->findStatusCountsByDate()['dates']);
    }

    // The trend is read once from the database, then again after a bulk delete that took rows away
    #[RequiresPhpExtension('pdo_sqlite')]
    public function testFindStatusCountsByDateIsCachedUntilABulkDelete(): void
    {
        $entityManager = $this->createEntityManager();
        $entityManager->persist($this->row('/a', 'urls-site', '2026-07-01'));
        $entityManager->persist($this->row('/b', 'urls-site', '2026-08-25'));
        $entityManager->flush();
        $registry = $this->createStub(ManagerRegistry::class);
        $registry->method('getManagerForClass')->willReturn($entityManager);
        $repository = new HealthCheckResultRepository($registry, $this->cache());

        $this->assertSame(['2026-07-01', '2026-08-25'], $repository->findStatusCountsByDate()['dates']);
        $entityManager->persist($this->row('/c', 'files-ui', '2026-08-26'));
        $entityManager->flush();
        $this->assertSame(['2026-07-01', '2026-08-25'], $repository->findStatusCountsByDate()['dates']);

        $this->assertSame(0, $repository->deleteOlderThan(new \DateTimeImmutable('2026-01-01')));
        $this->assertSame(['2026-07-01', '2026-08-25'], $repository->findStatusCountsByDate()['dates']);

        $this->assertSame(1, $repository->deleteOlderThan(new \DateTimeImmutable('2026-08-01')));
        $this->assertSame(['2026-08-25', '2026-08-26'], $repository->findStatusCountsByDate()['dates']);

        $this->assertSame(1, $repository->deleteByKindNotInUrls('files-ui', []));
        $this->assertSame(['2026-08-25'], $repository->findStatusCountsByDate()['dates']);
    }

    public function testFindLatestPerUrlAndKindInQueriesNothingOnAnEmptyList(): void
    {
        $repository = $this->createPartialMock(HealthCheckResultRepository::class, ['createQueryBuilder']);
        $repository->expects($this->never())->method('createQueryBuilder');

        $this->assertSame([], $repository->findLatestPerUrlAndKindIn([]));
    }

    // A taggable cache living as long as the test
    private function cache(): TagAwareAdapter
    {
        return new TagAwareAdapter(new ArrayAdapter());
    }

    // An in-memory SQLite database holding the health check table alone
    private function createEntityManager(): EntityManagerInterface
    {
        $config = ORMSetup::createAttributeMetadataConfig([\dirname(__DIR__, 2) . '/src/Entity'], true);
        $config->enableNativeLazyObjects(true);
        $config->setUseSchemaEditorApi(true);
        $entityManager = new EntityManager(DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true], $config), $config);
        new SchemaTool($entityManager)->createSchema([$entityManager->getClassMetadata(HealthCheckResult::class)]);

        return $entityManager;
    }

    // Runs findLatestPerUrlAndKindIn() against a repository whose query answers $rows, collecting into $asked the parameters each query was given
    /**
     * @param list<string>            $urls
     * @param list<HealthCheckResult> $rows
     * @param list<list<string>>|null $asked
     *
     * @return HealthCheckResult[]
     */
    private function find(array $urls, array $rows, ?array &$asked = null): array
    {
        $asked ??= [];

        $repository = $this->createPartialMock(HealthCheckResultRepository::class, ['createQueryBuilder']);
        $repository->method('createQueryBuilder')->willReturnCallback(function () use (&$asked, $rows): QueryBuilder {
            $query = $this->createMock(Query::class);
            $query->method('getResult')->willReturn($rows);

            $queryBuilder = $this->createMock(QueryBuilder::class);
            $queryBuilder->method('andWhere')->willReturnSelf();
            $queryBuilder->method('orderBy')->willReturnSelf();
            $queryBuilder->method('addOrderBy')->willReturnSelf();
            $queryBuilder->method('getQuery')->willReturn($query);
            $queryBuilder->method('setParameter')->willReturnCallback(function (string $name, mixed $value) use (&$asked, $queryBuilder): QueryBuilder {
                $asked[] = $value;

                return $queryBuilder;
            });

            return $queryBuilder;
        });

        return $repository->findLatestPerUrlAndKindIn($urls);
    }

    private function row(string $url, string $kind, string $checkedAt): HealthCheckResult
    {
        return new HealthCheckResult()
            ->setUrl($url)
            ->setKind($kind)
            ->setStatus(HealthCheckResult::STATUS_OK)
            ->setSummary('')
            ->setCheckedAt(new \DateTime($checkedAt));
    }
}
