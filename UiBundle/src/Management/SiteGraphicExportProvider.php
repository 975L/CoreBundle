<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Management;

use c975L\ConfigBundle\Management\ArchiveFileRegistrar;
use c975L\ConfigBundle\Management\ExportProviderInterface;
use c975L\UiBundle\Entity\Media;
use c975L\UiBundle\Repository\MediaRepository;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

// Exports site-wide graphics for "export sync all", as role Media are invisible to PageExportProvider
class SiteGraphicExportProvider implements ExportProviderInterface
{
    public function __construct(
        private readonly MediaRepository $mediaRepository,
        #[Autowire(param: 'kernel.project_dir')]
        private readonly string $projectDir,
    ) {
    }

    public function getKind(): string
    {
        return SiteGraphicImportProvider::KIND;
    }

    public function exportAll(): array
    {
        $graphics = $this->mediaRepository->createQueryBuilder('m')
            ->where('m.role IS NOT NULL')
            ->orderBy('m.role', \SortDirection::Ascending)
            ->addOrderBy('m.id', \SortDirection::Ascending)
            ->getQuery()
            ->getResult();

        return $this->serialize($graphics);
    }

    // @param iterable<Media> $graphics
    public function serialize(iterable $graphics): array
    {
        $files = [];
        $items = [];
        foreach ($graphics as $media) {
            $data = $this->exportGraphicData($media, $files);
            if (null !== $data) {
                $items[] = $data;
            }
        }

        return ['items' => $items, 'files' => $files];
    }

    // Registers the graphic file for the zip with a 'file' reference, skipping roles with no readable file
    private function exportGraphicData(Media $media, array &$files): ?array
    {
        $filename = $media->getFilename();
        if (null === $filename) {
            return null;
        }

        $registered = ArchiveFileRegistrar::register($this->projectDir, $filename, $files);
        if (null === $registered) {
            return null;
        }

        return [
            'role' => $media->getRole(),
            'originalFilename' => $registered['originalFilename'],
            'file' => $registered['archivePath'],
        ];
    }
}
