<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Repository;

use c975L\UiBundle\Entity\Block;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Block>
 */
class BlockRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Block::class);
    }

    // First block of a kind wherever it lives, for single blocks outside page content, such as footer social links
    public function findOneByKind(string $kind): ?Block
    {
        return $this->findOneBy(['kind' => $kind]);
    }

    // Every block of a kind across all owners, for site-wide screens like LegalModelController
    /** @return Block[] */
    public function findByKind(string $kind): array
    {
        return $this->findBy(['kind' => $kind], ['id' => 'ASC']);
    }

    // A run of blocks with their medias and, level by level, their slots - what a render of an owner's whole run reads, in one query per level rather than one per block (see OwnedBlocksExtension)
    /** @param iterable<Block> $blocks */
    public function preloadTree(iterable $blocks): void
    {
        $ids = [];
        foreach ($blocks as $block) {
            $ids[] = $block->getId();
        }

        if ([] === $ids) {
            return;
        }

        $this->createQueryBuilder('b')
            ->select('b, m')
            ->leftJoin('b.medias', 'm')
            ->andWhere('b.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->getQuery()
            ->getResult();

        $this->preloadSlots($blocks);
    }

    // Loads nested blocks and media one query per depth level, avoiding a query per lazy slot or leaf
    /** @param iterable<Block> $blocks */
    public function preloadSlots(iterable $blocks): void
    {
        $ids = [];
        foreach ($blocks as $block) {
            $ids[] = $block->getId();
        }

        // Stops at a level with no slots and skips visited blocks, so a self-ancestor row can't loop
        $visited = [];
        while ([] !== $ids) {
            $ids = array_values(array_diff(array_unique($ids), $visited));
            if ([] === $ids) {
                return;
            }

            $visited = array_merge($visited, $ids);

            // Fetch-joined on rows the entity manager already holds: this is what marks their slots initialized, hydrating the next level with its medias at the same time
            $level = $this->createQueryBuilder('b')
                ->select('b, s, sm')
                ->leftJoin('b.slots', 's')
                ->leftJoin('s.medias', 'sm')
                ->andWhere('b.id IN (:ids)')
                ->setParameter('ids', $ids)
                ->getQuery()
                ->getResult()
            ;

            $ids = [];
            foreach ($level as $block) {
                foreach ($block->getSlots() as $slot) {
                    $ids[] = $slot->getId();
                }
            }
        }
    }
}
