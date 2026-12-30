<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Management;

// Static helper for Sync archive format, not a trait since cross-package traits looked unused to analysis
class ArchiveFileRegistrar
{
    // Registers an existing file into &$files (archive path => disk path) and returns its reference, null when missing or unreadable
    public static function register(string $projectDir, string $filename, array &$files, string $directory = 'public'): ?array
    {
        $path = $projectDir . '/' . $directory . '/' . $filename;
        if (!is_file($path)) {
            return null;
        }

        $archivePath = 'files/' . bin2hex(random_bytes(8)) . '_' . basename($filename);
        $files[$archivePath] = $path;

        return ['archivePath' => $archivePath, 'originalFilename' => basename($filename)];
    }
}
