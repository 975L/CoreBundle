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
use c975L\UiBundle\Entity\Media;
use c975L\UiBundle\Repository\MediaRepository;
use c975L\UiBundle\Validator\AllowedUploadExtensionValidator;
use c975L\UiBundle\Validator\FixedIconFormat;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Vich\UploaderBundle\FileAbstraction\ReplacingFile;

// Imports "site_graphic" exports: singleton roles match by role, while the "error-image" pool is replaced to avoid duplicates
class SiteGraphicImportProvider implements ImportProviderInterface
{
    public const KIND = 'site_graphic';

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly MediaRepository $mediaRepository,
        private readonly ValidatorInterface $validator,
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
        $clearedRepeatableRoles = [];

        foreach ($items as $item) {
            // Untrusted manifest: escaping paths are ignored and names come from UiMediaNamer (AllowedUploadExtension)
            $path = null !== $filesDir ? ArchivePath::resolve($filesDir, $item['file'] ?? null) : null;
            $file = null !== $path ? new ReplacingFile($path, true, false, false) : null;

            // Runs the FixedIconFormat check on a throwaway row, so unconvertible or refused files leave the current one in place
            if (null !== $file && (AllowedUploadExtensionValidator::hasRefusedType($file) || !$this->isConvertible($item['role'], $file))) {
                continue;
            }

            [$media, $isNew] = $this->resolveMedia($item['role'], $clearedRepeatableRoles);

            if (null !== $file) {
                $media->setFile($file);
            }

            $this->em->persist($media);
            $isNew ? $created++ : $updated++;
        }

        $this->em->flush();

        return ['created' => $created, 'updated' => $updated];
    }

    // Validated before the real row is touched, a managed Media given a file being uploaded on flush whatever is decided afterwards
    private function isConvertible(string $role, ReplacingFile $file): bool
    {
        $candidate = new Media()->setRole($role);
        $candidate->setFile($file);

        return 0 === count($this->validator->validate($candidate, new FixedIconFormat()));
    }

    // A singleton role is updated in place, a repeatable one rebuilt, its rows dropped once per role @return array{0: Media, 1: bool} - the media to fill in, and whether it had to be created
    private function resolveMedia(string $role, array &$clearedRepeatableRoles): array
    {
        if (in_array($role, Media::getSingletonRoles(), true)) {
            $media = $this->mediaRepository->findOneByRole($role);

            return [$media ?? new Media()->setRole($role), null === $media];
        }

        if (!isset($clearedRepeatableRoles[$role])) {
            foreach ($this->mediaRepository->findBy(['role' => $role]) as $existing) {
                $this->em->remove($existing);
            }
            $clearedRepeatableRoles[$role] = true;
        }

        return [new Media()->setRole($role), true];
    }
}
