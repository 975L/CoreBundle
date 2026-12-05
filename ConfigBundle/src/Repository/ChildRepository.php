<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Repository;

use c975L\ConfigBundle\Contract\UserInterface;
use c975L\ConfigBundle\Entity\Child;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Child>
 */
class ChildRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Child::class);
    }

    // The profiles a parent follows, created by them or by another parent who invited them, by pseudo
    /** @return list<Child> */
    public function findByParent(UserInterface $parent): array
    {
        return $this->parentQuery($parent)->orderBy('c.pseudo', \SortDirection::Ascending)->getQuery()->getResult();
    }

    // One profile a parent follows, by its pseudo
    public function findOneByParentAndPseudo(UserInterface $parent, string $pseudo): ?Child
    {
        return $this->parentQuery($parent)->andWhere('c.pseudo = :pseudo')->setParameter('pseudo', $pseudo)->getQuery()->getOneOrNullResult();
    }

    // An account leaving: each profile it created that another parent follows is handed over to that parent, and the account stops following the others; the profiles left to it alone are then its own to delete. Returns the profiles handed over, child id => heir id, for what the site keeps under the parent's account to follow (see ChildHandOver)
    /** @return array<int, int|string> */
    public function handOver(UserInterface $leaving): array
    {
        $entityManager = $this->getEntityManager();
        $connection = $entityManager->getConnection();
        $heirs = $connection->fetchAllKeyValue('SELECT cp.child_id, MIN(cp.user_id) FROM site_child_profile_co_parent cp INNER JOIN site_child_profile c ON c.id = cp.child_id WHERE c.parent_id = ? GROUP BY cp.child_id', [$leaving->getId()]);
        foreach ($heirs as $childId => $heirId) {
            $connection->executeStatement('UPDATE site_child_profile SET parent_id = ? WHERE id = ?', [$heirId, $childId]);
            $connection->executeStatement('DELETE FROM site_child_profile_co_parent WHERE child_id = ? AND user_id = ?', [$childId, $heirId]);
        }
        $connection->executeStatement('DELETE FROM site_child_profile_co_parent WHERE user_id = ?', [$leaving->getId()]);

        // The profiles already loaded read their new parent
        foreach (array_keys($heirs) as $childId) {
            $child = $entityManager->getUnitOfWork()->tryGetById($childId, Child::class);
            if ($child instanceof Child) {
                $entityManager->refresh($child);
            }
        }

        return array_map(static fn (int | string $heirId): int | string => is_numeric($heirId) ? (int) $heirId : $heirId, $heirs);
    }

    // Removes every profile left to a parent, the account they hang on being anonymized rather than deleted
    public function removeForParent(UserInterface $parent): void
    {
        $this->createQueryBuilder('c')
            ->delete()
            ->where('c.parent = :parent')
            ->setParameter('parent', $parent)
            ->getQuery()
            ->execute();
    }

    // The profiles a parent follows, the first one or another
    private function parentQuery(UserInterface $parent): QueryBuilder
    {
        return $this->createQueryBuilder('c')
            ->distinct()
            ->leftJoin('c.coParents', 'cp')
            ->where('c.parent = :parent OR cp = :parent')
            ->setParameter('parent', $parent);
    }
}
