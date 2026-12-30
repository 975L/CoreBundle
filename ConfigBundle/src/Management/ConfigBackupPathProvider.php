<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Management;

// Declares only its own folders, each bundle declaring its uploads
class ConfigBackupPathProvider implements BackupPathProviderInterface
{
    public function getBackupPaths(): array
    {
        return [
            // .env.local, unversioned and needed to start a restored server, archived with history every run
            new BackupPath('.env.local', BackupPath::MODE_ARCHIVE),
            // Mobile app OTA updates, mirrored in place and excluded from the intrusion check their .htaccess would trip
            new BackupPath('public/app-updates', BackupPath::MODE_MIRROR, false),
        ];
    }
}
