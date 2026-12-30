<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Repository;

use c975L\UiBundle\Entity\Media;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Media>
 */
class MediaRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Media::class);
    }

    public function findOneByRole(string $role): ?Media
    {
        return $this->findOneBy(['role' => $role]);
    }

    // @return Media[] Every site-wide singleton role row (logo, favicon...) in one query - see MediaExtension::preloadSingletonRoles()
    public function findBySingletonRoles(): array
    {
        return $this->findBy(['role' => Media::getSingletonRoles()]);
    }

    // @return Media[] PDF rows to check for thumbnails, by extension alone since browser mime types are unreliable
    public function findPdfs(): array
    {
        return $this->createQueryBuilder('m')
            ->where('m.filename LIKE :pdfExtension')
            ->setParameter('pdfExtension', '%.pdf')
            ->orderBy('m.filename', \SortDirection::Ascending)
            ->getQuery()
            ->getResult();
    }

    // @return Media[] Rows possibly still SVG, by mime type and extension since icon files are renamed
    public function findSvgCandidates(): array
    {
        return $this->createQueryBuilder('m')
            ->where('m.mimeType LIKE :svgMimeType')
            ->orWhere('m.filename LIKE :svgExtension')
            ->setParameter('svgMimeType', 'image/svg%')
            ->setParameter('svgExtension', '%.svg')
            ->orderBy('m.filename', \SortDirection::Ascending)
            ->getQuery()
            ->getResult();
    }

    // @return int[] The ids of a repeatable role's rows (error-image...), what MediaExtension caches to pick one at random without querying the pool on every call
    public function findIdsByRole(string $role): array
    {
        return array_map(intval(...), $this->createQueryBuilder('m')
            ->select('m.id')
            ->where('m.role = :role')
            ->setParameter('role', $role)
            ->getQuery()
            ->getSingleColumnResult());
    }

    // @return Media[] Rows naming a file, empty strings excluded, for the on-disk check
    public function findWithFilename(): array
    {
        return $this->createQueryBuilder('m')
            ->where('m.filename IS NOT NULL AND m.filename != :empty')
            ->setParameter('empty', '')
            ->orderBy('m.filename', \SortDirection::Ascending)
            ->getQuery()
            ->getResult()
        ;
    }

    // @return Media[] Media of blocks, block eagerly loaded, inner join to skip loose rows; feeds getBinnedOnlyMediaIds()
    public function findAttachedToBlock(): array
    {
        return $this->createQueryBuilder('m')
            ->addSelect('b')
            ->innerJoin('m.block', 'b')
            ->getQuery()
            ->getResult()
        ;
    }

    // @return Media[] Library for UiMcpProvider, latest first, search with escaped wildcards, optionally without alt only
    public function findForAgents(?string $search, bool $withoutAlt, int $limit): array
    {
        $builder = $this->createQueryBuilder('m')
            ->addSelect('b')
            ->leftJoin('m.block', 'b')
            ->orderBy('m.id', \SortDirection::Descending)
            ->setMaxResults($limit);

        $this->searchWords($builder, (string) $search);

        if ($withoutAlt) {
            $builder->andWhere('m.alt IS NULL OR m.alt = :empty')->setParameter('empty', '');
        }

        return $builder->getQuery()->getResult();
    }

    // @return Media[] Pictures and videos for MediaPickableMediaProvider: public, rights-free, no SVG, searched with escaped wildcards
    public function findPickable(string $search, int $limit): array
    {
        $builder = $this->createQueryBuilder('m')
            ->where('m.filename IS NOT NULL AND m.filename <> :empty')
            ->andWhere('(m.mimeType LIKE :image AND m.mimeType <> :svg) OR m.mimeType LIKE :video')
            ->andWhere('m.membersOnly = false AND m.rightsReserved = false')
            ->setParameter('empty', '')
            ->setParameter('image', 'image/%')
            ->setParameter('svg', 'image/svg+xml')
            ->setParameter('video', 'video/%')
            ->orderBy('m.id', \SortDirection::Descending)
            ->setMaxResults(max(1, $limit));

        $this->searchWords($builder, $search);

        return $builder->getQuery()->getResult();
    }

    // Looks for the words in the alt text, caption, name and file name, their wildcards escaped, nothing when they are blank
    private function searchWords(QueryBuilder $builder, string $search): void
    {
        if ('' !== trim($search)) {
            $builder
                ->andWhere('m.alt LIKE :words OR m.label LIKE :words OR m.name LIKE :words OR m.filename LIKE :words')
                ->setParameter('words', '%' . addcslashes(trim($search), '%_\\') . '%');
        }
    }

    // @return Media[] Rows lacking width or height, empty string included, for MediaDimensionsCommand
    public function findWithoutDimensions(): array
    {
        return $this->createQueryBuilder('m')
            ->where('m.width IS NULL OR m.width = :empty OR m.height IS NULL OR m.height = :empty')
            ->setParameter('empty', '')
            ->getQuery()
            ->getResult()
        ;
    }
}
