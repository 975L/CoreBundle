<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Management;

// Implement in bundles holding files neither git nor dumps restore, instead of archiving public/ and private/ whole
interface BackupPathProviderInterface
{
    /** @return BackupPath[] paths relative to the project directory, the ones that don't exist being skipped */
    public function getBackupPaths(): array;
}
