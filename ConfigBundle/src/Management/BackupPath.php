<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Management;

use Symfony\Component\DependencyInjection\Attribute\Exclude;

// A declared irreplaceable path, #[Exclude] since a value object in src/ would break container compilation
#[Exclude]
class BackupPath
{
    // Small files such as .env.local, neither in git nor database, archived each run with history
    public const MODE_ARCHIVE = 'archive';

    // Large files mirrored uncompressed, since bzip2 gains little on photos and costs an hour
    public const MODE_MIRROR = 'mirror';

    public function __construct(
        // Relative to the project directory ('public/medias'), which is what the archive stores, what the manifest publishes and what a restore has to name
        public readonly string $path,
        public readonly string $mode = self::MODE_ARCHIVE,
        // Written by visitors and editors, so walked by the intrusion check; false for a folder a deployment script fills, whose own .htaccess is no trace of anyone
        public readonly bool $uploads = true,
    ) {
    }
}
