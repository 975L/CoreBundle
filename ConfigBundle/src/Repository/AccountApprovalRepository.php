<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Repository;

use c975L\ConfigBundle\Entity\AccountApproval;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<AccountApproval>
 */
class AccountApprovalRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AccountApproval::class);
    }

    // The ids of the accounts still waiting for an administrator, read once for a whole list of users
    /** @return list<int> */
    public function findPendingUserIds(): array
    {
        return array_map(intval(...), $this->createQueryBuilder('a')
            ->select('IDENTITY(a.user)')
            ->where('a.approvedAt IS NULL')
            ->getQuery()
            ->getSingleColumnResult());
    }
}
