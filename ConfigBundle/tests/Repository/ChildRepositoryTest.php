<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Repository;

use c975L\ConfigBundle\Entity\Child;
use c975L\ConfigBundle\Repository\ChildRepository;
use c975L\ConfigBundle\Tests\Fixtures\UserStub;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\UnitOfWork;
use PHPUnit\Framework\TestCase;

class ChildRepositoryTest extends TestCase
{
    // The profiles a parent follows are those they created and those another parent invited them to, each once
    public function testFindByParentReadsBothParents(): void
    {
        $child = new Child()->setPseudo('item-1');
        $parent = new UserStub('parent@example.com');

        $query = $this->createStub(Query::class);
        $query->method('getResult')->willReturn([$child]);

        $queryBuilder = $this->createMock(QueryBuilder::class);
        $queryBuilder->expects($this->once())->method('distinct')->willReturnSelf();
        $queryBuilder->expects($this->once())->method('leftJoin')->with('c.coParents', 'cp')->willReturnSelf();
        $queryBuilder->expects($this->once())->method('where')->with('c.parent = :parent OR cp = :parent')->willReturnSelf();
        $queryBuilder->expects($this->once())->method('setParameter')->with('parent', $parent)->willReturnSelf();
        $queryBuilder->expects($this->once())->method('orderBy')->with('c.pseudo', \SortDirection::Ascending)->willReturnSelf();
        $queryBuilder->method('getQuery')->willReturn($query);

        $repository = $this->createPartialMock(ChildRepository::class, ['createQueryBuilder']);
        $repository->expects($this->once())->method('createQueryBuilder')->willReturn($queryBuilder);

        $this->assertSame([$child], $repository->findByParent($parent));
    }

    // Each profile another parent follows goes to the first of them, who stops being a co-parent of it; the leaving account follows nothing anymore
    public function testHandOverGivesEachSharedProfileToItsFirstCoParent(): void
    {
        $leaving = new UserStub('parent@example.com')->withId(7);
        $statements = [];

        $connection = $this->createStub(Connection::class);
        $connection->method('fetchAllKeyValue')->willReturn([3 => '12', 4 => '15']);
        $connection->method('executeStatement')->willReturnCallback(static function (string $sql, array $parameters) use (&$statements): int {
            $statements[] = [$sql, $parameters];

            return 1;
        });

        $this->assertSame([3 => 12, 4 => 15], $this->repository($connection)->handOver($leaving));
        $this->assertSame([
            ['UPDATE site_child_profile SET parent_id = ? WHERE id = ?', ['12', 3]],
            ['DELETE FROM site_child_profile_co_parent WHERE child_id = ? AND user_id = ?', [3, '12']],
            ['UPDATE site_child_profile SET parent_id = ? WHERE id = ?', ['15', 4]],
            ['DELETE FROM site_child_profile_co_parent WHERE child_id = ? AND user_id = ?', [4, '15']],
            ['DELETE FROM site_child_profile_co_parent WHERE user_id = ?', [7]],
        ], $statements);
    }

    // A profile followed by nobody else is handed to no one, the account still leaving every profile it was invited to
    public function testHandOverWithNoCoParentOnlyLeavesTheInvitedProfiles(): void
    {
        $statements = [];

        $connection = $this->createStub(Connection::class);
        $connection->method('fetchAllKeyValue')->willReturn([]);
        $connection->method('executeStatement')->willReturnCallback(static function (string $sql, array $parameters) use (&$statements): int {
            $statements[] = [$sql, $parameters];

            return 0;
        });

        $this->assertSame([], $this->repository($connection)->handOver(new UserStub('parent@example.com')->withId(7)));
        $this->assertSame([['DELETE FROM site_child_profile_co_parent WHERE user_id = ?', [7]]], $statements);
    }

    // The profiles left to a parent are deleted in one query, by their parent
    public function testRemoveForParentDeletesTheirProfiles(): void
    {
        $parent = new UserStub('parent@example.com');

        $query = $this->createMock(Query::class);
        $query->expects($this->once())->method('execute');

        $queryBuilder = $this->createMock(QueryBuilder::class);
        $queryBuilder->expects($this->once())->method('delete')->willReturnSelf();
        $queryBuilder->expects($this->once())->method('where')->with('c.parent = :parent')->willReturnSelf();
        $queryBuilder->expects($this->once())->method('setParameter')->with('parent', $parent)->willReturnSelf();
        $queryBuilder->method('getQuery')->willReturn($query);

        $repository = $this->createPartialMock(ChildRepository::class, ['createQueryBuilder']);
        $repository->expects($this->once())->method('createQueryBuilder')->willReturn($queryBuilder);

        $repository->removeForParent($parent);
    }

    // The repository over that connection, no profile loaded yet
    private function repository(Connection $connection): ChildRepository
    {
        $entityManager = $this->createStub(EntityManagerInterface::class);
        $entityManager->method('getConnection')->willReturn($connection);
        $entityManager->method('getUnitOfWork')->willReturn($this->createStub(UnitOfWork::class));

        $repository = $this->createPartialMock(ChildRepository::class, ['getEntityManager']);
        $repository->expects($this->once())->method('getEntityManager')->willReturn($entityManager);

        return $repository;
    }
}
