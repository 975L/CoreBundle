<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Service\Export;

use Symfony\Component\HttpFoundation\BinaryFileResponse;

// Gathers every ExportProvider into one re-importable zip for the "export sync all" shortcut; uninstalled providers just contribute nothing
class SyncAllExporter
{
    public function __construct(
        private readonly iterable $exportProviders,
        private readonly ContentExporter $contentExporter,
    ) {
    }

    public function export(): BinaryFileResponse
    {
        $exports = [];
        foreach ($this->exportProviders as $provider) {
            $data = $provider->exportAll();
            $exports[] = [
                'kind' => $provider->getKind(),
                'items' => $data['items'],
                'files' => $data['files'] ?? [],
            ];
        }

        return $this->contentExporter->exportMultiple($exports);
    }
}
