<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Repository;

use c975L\UiBundle\Entity\Report;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Report>
 */
class ReportRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Report::class);
    }

    // The latest reports first, for the agents
    /** @return list<Report> */
    public function findLatest(int $limit): array
    {
        return $this->createQueryBuilder('r')
            ->orderBy('r.id', \SortDirection::Descending)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult()
        ;
    }

    // The reports written after the last one a console took, oldest first so its cursor only ever moves forward
    /** @return list<Report> */
    public function findAfter(int $afterId, int $limit): array
    {
        return $this->createQueryBuilder('r')
            ->andWhere('r.id > :after')
            ->setParameter('after', $afterId)
            ->orderBy('r.id', \SortDirection::Ascending)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult()
        ;
    }

    // Deletes the reports older than the date given, answering how many went
    public function deleteOlderThan(\DateTimeImmutable $before): int
    {
        return (int) $this->createQueryBuilder('r')
            ->delete()
            ->andWhere('r.createdAt < :before')
            ->setParameter('before', $before)
            ->getQuery()
            ->execute()
        ;
    }
}
