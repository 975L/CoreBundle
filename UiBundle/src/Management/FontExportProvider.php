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
use c975L\UiBundle\Entity\Font;
use c975L\UiBundle\Repository\FontRepository;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

// Serializes Fonts with their files for ContentExporter, shared by exportSelection() and exportAll()
class FontExportProvider implements ExportProviderInterface
{
    public function __construct(
        private readonly FontRepository $fontRepository,
        #[Autowire(param: 'kernel.project_dir')]
        private readonly string $projectDir,
    ) {
    }

    public function getKind(): string
    {
        return FontImportProvider::KIND;
    }

    public function exportAll(): array
    {
        return $this->serialize($this->fontRepository->findAllOrdered());
    }

    // @param iterable<Font> $fonts
    public function serialize(iterable $fonts): array
    {
        $files = [];
        $items = [];
        foreach ($fonts as $font) {
            $fontData = $this->exportFontData($font, $files);
            if (null !== $fontData) {
                $items[] = $fontData;
            }
        }

        return ['items' => $items, 'files' => $files];
    }

    // Registers the font file for the zip and returns a 'file' reference, or null if unreadable
    private function exportFontData(Font $font, array &$files): ?array
    {
        $filename = $font->getFilename();
        if (null === $filename) {
            return null;
        }

        $registered = ArchiveFileRegistrar::register($this->projectDir, $filename, $files);
        if (null === $registered) {
            return null;
        }

        return [
            'name' => $font->getName(),
            'weight' => $font->getWeight(),
            'style' => $font->getStyle(),
            'originalFilename' => $registered['originalFilename'],
            'file' => $registered['archivePath'],
        ];
    }
}
