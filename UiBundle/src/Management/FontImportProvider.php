<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Management;

use c975L\ConfigBundle\Management\ArchivePath;
use c975L\ConfigBundle\Management\ImportProviderInterface;
use c975L\UiBundle\Entity\Font;
use c975L\UiBundle\Repository\FontRepository;
use Doctrine\ORM\EntityManagerInterface;
use Vich\UploaderBundle\FileAbstraction\ReplacingFile;

// Imports "site_font" exports, matched by name, weight and style, always overwriting the file as PageImportProvider does
class FontImportProvider implements ImportProviderInterface
{
    public const KIND = 'site_font';

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly FontRepository $fontRepository,
    ) {
    }

    public function supportsImport(string $kind): bool
    {
        return self::KIND === $kind;
    }

    public function import(array $items, ?string $filesDir = null): array
    {
        $created = 0;
        $updated = 0;

        foreach ($items as $item) {
            $font = $this->fontRepository->findOneBy([
                'name' => $item['name'],
                'weight' => $item['weight'],
                'style' => $item['style'],
            ]);
            $isNew = null === $font;
            $font ??= new Font();

            $font
                ->setName($item['name'])
                ->setWeight($item['weight'])
                ->setStyle($item['style']);

            $file = $this->archiveFile($filesDir, $item['file'] ?? null);
            if (null !== $file) {
                $font->setFile($file);
            }

            $this->em->persist($font);
            $isNew ? $created++ : $updated++;
        }

        $this->em->flush();

        return ['created' => $created, 'updated' => $updated];
    }

    // Untrusted manifest: escaping paths and non-fonts are ignored, keeping the current file
    private function archiveFile(?string $filesDir, mixed $relative): ?ReplacingFile
    {
        $path = null !== $filesDir ? ArchivePath::resolve($filesDir, $relative) : null;
        if (null === $path || !\in_array(strtolower(pathinfo($path, \PATHINFO_EXTENSION)), Font::FILE_EXTENSIONS, true)) {
            return null;
        }

        return new ReplacingFile($path, true, false, false);
    }
}
