<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Management;

use c975L\ConfigBundle\Management\BackupPath;
use c975L\ConfigBundle\Management\BackupPathProviderInterface;
use c975L\UiBundle\Entity\Media;

// Where this bundle's uploads land, as UiMediaNamer writes them. A path that isn't on disk is skipped, so an install using none of these declares nothing extra and reports nothing missing
class UiBackupPathProvider implements BackupPathProviderInterface
{
    // Roles without icon spec may be webp or keep their extension (SVG logo), so both are declared and missing ones skipped
    private const array FREE_EXTENSIONS = ['webp', 'svg'];

    public function getBackupPaths(): array
    {
        $paths = [
            // Media's role and block uploads (Media::getVichMediaPath), shared with SiteBundle's own CollectionItem
            new BackupPath('public/medias/site', BackupPath::MODE_MIRROR),
            // The same uploads reserved to members, moved out of public/ by MediaMembersOnlyListener
            new BackupPath(Media::MEMBERS_ONLY_DIRECTORY . '/medias/site', BackupPath::MODE_MIRROR),
            // Font's uploaded files (Font::getVichMediaPath)
            new BackupPath('public/medias/fonts', BackupPath::MODE_MIRROR),
        ];

        // Declares singleton graphics at public/ root for backup, read off the roles so none is left out again
        foreach (Media::getSingletonRoles() as $role) {
            $spec = Media::getFixedIconSpecs()[$role] ?? null;
            $extensions = null !== $spec ? [$spec['format']] : self::FREE_EXTENSIONS;

            foreach ($extensions as $extension) {
                $paths[] = new BackupPath(sprintf('public/%s.%s', $role, $extension), BackupPath::MODE_ARCHIVE);
            }
        }

        return $paths;
    }
}
