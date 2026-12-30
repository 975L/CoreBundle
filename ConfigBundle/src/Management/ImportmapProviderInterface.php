<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Management;

// Implement to add bundle importmap entries to the app, written by c975l:config:check-importmap
interface ImportmapProviderInterface
{
    // Scripts of the /management dashboard only: 'path' is relative to the declaring bundle's directory, or to the project root for the application's own
    /** @return array<string, array{path: string, entrypoint?: bool}> import name (e.g. '@c975l/my-bundle/controllers-admin.js') => entry */
    public function getAdminImportmapEntries(): array;

    // Entries for front-end scripts and other AssetMapper dependencies, [] if none
    /** @return array<string, array{path: string, entrypoint?: bool}> import name => entry */
    public function getImportmapEntries(): array;
}
