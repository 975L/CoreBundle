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
use Doctrine\ORM\Tools\SchemaTool;
use Doctrine\Persistence\ManagerRegistry;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Adapter\TagAwareAdapter;

// The queries reading the health check history, which must stay bounded in SQL as it grows with every run
class HealthCheckResultRepositoryTest extends TestCase
{
    // A batch of urls, run on a real SQLite database: the latest row of each (url, kind), the older runs never hydrated as they exhausted the memory
    #[RequiresPhpExtension('pdo_sqlite')]
    public function testFindLatestPerUrlAndKindInHydratesTheLatestRowsOnly(): void
    {
        $entityManager = $this->createEntityManager();
        $rows = [
            $this->row('/a', 'urls-site', '2026-07-25'),
            $this->row('/a', 'urls-site', '2026-08-25'),
            $this->row('/a', 'security-headers', '2026-08-24'),
            $this->row('/b', 'urls-site', '2026-07-26'),
            $this->row('/b', 'urls-site', '2026-08-26'),
            $this->row('/c', 'urls-site', '2026-08-27'),
        ];
        foreach ($rows as $row) {
            $entityManager->persist($row);
        }
        $entityManager->flush();
        $entityManager->clear();

        $registry = $this->createStub(ManagerRegistry::class);
        $registry->method('getManagerForClass')->willReturn($entityManager);
        $found = new HealthCheckResultRepository($registry, $this->cache())->findLatestPerUrlAndKindIn(['/a', '/b']);

        $this->assertSame(
            ['/a security-headers 2026-08-24', '/a urls-site 2026-08-25', '/b urls-site 2026-08-26'],
            array_map(static fn (HealthCheckResult $row): string => $row->getUrl() . ' ' . $row->getKind() . ' ' . $row->getCheckedAt()->format('Y-m-d'), $found)
        );
        $this->assertCount(3, $entityManager->getUnitOfWork()->getIdentityMap()[HealthCheckResult::class]);
    }

    // The whole site, run on a real SQLite database: the latest row of each (url, kind), sorted, its ids read first as MariaDB scans the whole history for a subquery
    #[RequiresPhpExtension('pdo_sqlite')]
    public function testFindLatestPerUrlAndKindReadsTheLatestIdsFirst(): void
    {
        $entityManager = $this->createEntityManager();
        $older = $this->row('/a', 'urls-site', '2026-08-01');
        $otherPage = $this->row('/b', 'urls-site', '2026-08-26');
        $latest = $this->row('/a', 'urls-site', '2026-08-25');
        $headers = $this->row('/a', 'security-headers', '2026-08-24');
        foreach ([$older, $otherPage, $latest, $headers] as $row) {
            $entityManager->persist($row);
        }
        $entityManager->flush();

        $registry = $this->createStub(ManagerRegistry::class);
        $registry->method('getManagerForClass')->willReturn($entityManager);
        $repository = $this->getMockBuilder(HealthCheckResultRepository::class)
            ->setConstructorArgs([$registry, $this->cache()])
            ->onlyMethods(['findLatestIdPerUrlAndKind'])
            ->getMock();
        $repository->expects($this->once())->method('findLatestIdPerUrlAndKind')->with(null)->willReturn([$otherPage->getId(), $latest->getId(), $headers->getId()]);

        $this->assertSame([$headers, $latest, $otherPage], $repository->findLatestPerUrlAndKind());
    }

    // The ids every reading starts from, run on a real SQLite database: the last one of each (url, kind), of the whole site or of some urls
    #[RequiresPhpExtension('pdo_sqlite')]
    public function testFindLatestIdPerUrlAndKindKeepsTheLastIdOfEach(): void
    {
        $entityManager = $this->createEntityManager();
        $older = $this->row('/a', 'urls-site', '2026-08-01');
        $latest = $this->row('/a', 'urls-site', '2026-08-25');
        $otherPage = $this->row('/b', 'urls-site', '2026-08-26');
        foreach ([$older, $latest, $otherPage] as $row) {
            $entityManager->persist($row);
        }
        $entityManager->flush();

        $registry = $this->createStub(ManagerRegistry::class);
        $registry->method('getManagerForClass')->willReturn($entityManager);
        $repository = new HealthCheckResultRepository($registry, $this->cache());

        $this->assertEqualsCanonicalizing([$latest->getId(), $otherPage->getId()], $repository->findLatestIdPerUrlAndKind());
        $this->assertSame([$latest->getId()], $repository->findLatestIdPerUrlAndKind(['/a']));
        $this->assertSame([], $repository->findLatestIdPerUrlAndKind(['/c']));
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

    // The health check page, run on a real SQLite database: a sum per kind, the site-wide kinds apart, and the others by batch, what is to handle first
    #[RequiresPhpExtension('pdo_sqlite')]
    public function testThePageRowsAreReadByBatchWarningsAndErrorsFirst(): void
    {
        $entityManager = $this->createEntityManager();
        $rows = [
            $this->row('/a', 'w3c-css', '2026-08-01')->setStatus(HealthCheckResult::STATUS_ERROR),
            $this->row('/a', 'w3c-css', '2026-08-25')->setStatus(HealthCheckResult::STATUS_OK),
            $this->row('/c', 'w3c-css', '2026-08-26')->setStatus(HealthCheckResult::STATUS_WARNING)->setAcknowledgedAt(new \DateTime('2026-08-27')),
            $this->row('/b', 'pagespeed', '2026-08-24')->setStatus(HealthCheckResult::STATUS_ERROR),
            $this->row('/b', 'w3c-css', '2026-08-23')->setStatus(HealthCheckResult::STATUS_SKIPPED),
            $this->row('/', 'ssl-certificate', '2026-08-28')->setStatus(HealthCheckResult::STATUS_ERROR),
        ];
        foreach ($rows as $row) {
            $entityManager->persist($row);
        }
        $entityManager->flush();
        $entityManager->clear();

        $registry = $this->createStub(ManagerRegistry::class);
        $registry->method('getManagerForClass')->willReturn($entityManager);
        $repository = new HealthCheckResultRepository($registry, $this->cache());

        $this->assertEquals([
            'pagespeed' => ['count' => 1, 'actionable' => 1, 'lastCheckedAt' => new \DateTimeImmutable('2026-08-24')],
            'ssl-certificate' => ['count' => 1, 'actionable' => 1, 'lastCheckedAt' => new \DateTimeImmutable('2026-08-28')],
            'w3c-css' => ['count' => 3, 'actionable' => 1, 'lastCheckedAt' => new \DateTimeImmutable('2026-08-26')],
        ], $repository->summarizeLatestPerKind());
        $this->assertArrayNotHasKey(HealthCheckResult::class, $entityManager->getUnitOfWork()->getIdentityMap());

        $names = static fn (array $found): array => array_map(static fn (HealthCheckResult $row): string => $row->getUrl() . ' ' . $row->getKind(), $found);
        $this->assertSame(['/b pagespeed', '/c w3c-css', '/a w3c-css'], $names($repository->findLatestBatchExceptKinds(['ssl-certificate'], 0, 3)));
        $this->assertSame(['/b w3c-css'], $names($repository->findLatestBatchExceptKinds(['ssl-certificate'], 3, 3)));
        $this->assertSame(['/ ssl-certificate'], $names($repository->findLatestOfKinds(['ssl-certificate'])));
        $this->assertSame(['/a w3c-css'], $names($repository->findLatestOfKinds(['w3c-css'], 1, 1)));
        $this->assertSame(['/ ssl-certificate', '/b pagespeed', '/c w3c-css'], $names($repository->findLatestOfStatuses([HealthCheckResult::STATUS_ERROR, HealthCheckResult::STATUS_WARNING])));
        $this->assertSame(['/ ssl-certificate'], $names($repository->findLatestOfStatuses([HealthCheckResult::STATUS_ERROR], 1)));

        $groups = array_column(array_map(static fn (array $group): array => [$group['kind'] . ' ' . $group['status'], [$group['count'], $group['acknowledged'], $group['lastCheckedAt']->format('Y-m-d')]], $repository->countLatestPerKindAndStatus()), 1, 0);
        ksort($groups);
        $this->assertSame([
            'pagespeed error' => [1, 0, '2026-08-24'],
            'ssl-certificate error' => [1, 0, '2026-08-28'],
            'w3c-css ok' => [1, 0, '2026-08-25'],
            'w3c-css skipped' => [1, 0, '2026-08-23'],
            'w3c-css warning' => [1, 1, '2026-08-26'],
        ], $groups);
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

    // The latest ids of the whole site are read once for every reading, then again after a purge, which itself never reads the cached ones
    #[RequiresPhpExtension('pdo_sqlite')]
    public function testTheLatestIdsOfTheSiteAreCachedUntilABulkDelete(): void
    {
        $entityManager = $this->createEntityManager();
        $first = $this->row('/a', 'urls-site', '2026-07-01');
        $entityManager->persist($first);
        $entityManager->flush();
        $registry = $this->createStub(ManagerRegistry::class);
        $registry->method('getManagerForClass')->willReturn($entityManager);
        $repository = new HealthCheckResultRepository($registry, $this->cache());

        $this->assertSame([$first], $repository->findLatestPerUrlAndKind());
        $second = $this->row('/b', 'urls-site', '2026-08-25');
        $entityManager->persist($second);
        $entityManager->flush();
        $this->assertSame([$first], $repository->findLatestOfStatuses([HealthCheckResult::STATUS_OK]));
        $this->assertSame([$second], $repository->findLatestPerUrlAndKindIn(['/b']));
        $this->assertEqualsCanonicalizing([$first->getId(), $second->getId()], $repository->findLatestIdPerUrlAndKind());

        $this->assertSame(1, $repository->deleteOlderThan(new \DateTimeImmutable('2026-08-01')));
        $this->assertSame([$second], $repository->findLatestPerUrlAndKind());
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
