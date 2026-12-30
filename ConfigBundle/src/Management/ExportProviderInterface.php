<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Management;

// Implement ExportProviderInterface in Management/ to join "export sync all", same kinds and natural keys as import
interface ExportProviderInterface
{
    // The string embedded in the export payload for this provider's items (see ContentExporter), stable across dev/prod (eg. "site_page").
    public function getKind(): string;

    // Shapes ContentExporter::export() expects, 'items' JSON-able and 'files' archive path to disk path
    /** @return array{items: list<array<string, mixed>>, files: array<string, string>} */
    public function exportAll(): array;
}
