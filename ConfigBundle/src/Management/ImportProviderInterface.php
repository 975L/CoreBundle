<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Management;

// Implement in Management/ to import uploads of its "kind", matching natural keys rather than ids
interface ImportProviderInterface
{
    // $kind is the string embedded in the export payload (see ContentExporter::export()), stable across dev/prod (eg. "site_page").
    public function supportsImport(string $kind): bool;

    /**
     * @param list<array<string, mixed>> $items    the payload's raw "items" array, one entry per exported entity
     * @param string|null                $filesDir the directory the export's zip archive was extracted into (see ContentImportController) - any 'file' reference inside $items (eg. a Block's Media, a "files/xxx.jpg" path) is relative to it; null for a kind that never carries files
     *
     * @return array{created: int, updated: int}
     */
    public function import(array $items, ?string $filesDir = null): array;
}
