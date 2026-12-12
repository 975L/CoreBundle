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

    // @return Media[] Rows holding a PDF, for the check that then looks for each one's thumbnail on disk (see PdfThumbnailHealthCheckProvider). Unlike findSvgCandidates() the extension alone decides: a PDF is never rewritten to another format on upload, and the mime type a browser sent for it is the unreliable half here (application/octet-stream from some clients)
    public function findPdfs(): array
    {
        return $this->createQueryBuilder('m')
            ->where('m.filename LIKE :pdfExtension')
            ->setParameter('pdfExtension', '%.pdf')
            ->orderBy('m.filename', \SortDirection::Ascending)
            ->getQuery()
            ->getResult();
    }

    // @return Media[] Rows whose stored file may still be SVG markup, for a check that then reads each one (see SiteBundle's SvgFontsHealthCheckProvider). Both the mime type and the extension are looked at: an icon role's file is renamed to the role's own .ico/.png on upload, so only the mime type it came in with says what it holds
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

    // @return Media[] Rows naming a file, for the check that then looks for each one on disk (see MediaFilesHealthCheckProvider). An empty string counts as naming none, a row created for its caption alone never having held a file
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

    // @return Media[] The rows hanging off a Block, with it already loaded - what MediaUsageRegistry::getBinnedOnlyMediaIds() is fed to decide which medias the library leaves out. The join is inner on purpose: only a media a block draws can be used by a binned page alone, so a library holding thousands of loose rows never reads them. The select is the point: BlockMediaUsageProvider reads each block's label and kind, and a lazy relation would fetch them one row at a time
    public function findAttachedToBlock(): array
    {
        return $this->createQueryBuilder('m')
            ->addSelect('b')
            ->innerJoin('m.block', 'b')
            ->getQuery()
            ->getResult()
        ;
    }

    // @return Media[] The library as UiMcpProvider lists it, the latest first: the words looked for in the alt text, caption, name and file name, their wildcards escaped, only the rows without an alt text when asked, the block joined for MediaUsageRegistry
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

    // @return Media[] The pictures and videos MediaPickableMediaProvider offers, the latest first: a file named, public and free of reserved rights, no SVG the picker could not turn into a JPEG, the words looked for in the alt text, caption, name and file name, their wildcards escaped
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

    // @return Media[] Rows whose width or height is still unset - what MediaDimensionsCommand backfills. An empty string counts as unset: the admin form (see MediaUploadType) submits one for a field left blank, where an untouched row holds null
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
