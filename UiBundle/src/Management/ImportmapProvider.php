<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Management;

use c975L\ConfigBundle\Management\ImportmapProviderInterface;

// Same import names as ScriptProvider, telling c975l:config:check-importmap the importmap.php entries needed
class ImportmapProvider implements ImportmapProviderInterface
{
    public function getAdminImportmapEntries(): array
    {
        return [
            '@c975l/ui-bundle/controllers-admin.js' => [
                'path' => 'assets/controllers-admin.js',
                'entrypoint' => true,
            ],
            // No entrypoint as it's imported by name, but declared since a missing importmap entry breaks the whole importer
            '@c975l/ui-bundle/pointer-sort.js' => [
                'path' => 'assets/js/pointer-sort.js',
            ],
            // No entrypoint, same as pointer-sort.js: Donovan's panel imported by name from PilotBundle's own shell, its script written once
            '@c975l/ui-bundle/ai-assistant.js' => [
                'path' => 'assets/js/ai-assistant.js',
            ],
        ];
    }

    public function getImportmapEntries(): array
    {
        return [
            '@c975l/ui-bundle/controllers.js' => [
                'path' => 'assets/controllers.js',
                'entrypoint' => true,
            ],
            // No entrypoint, imported by name by PaymentBundle's basket handlers to reuse language and translation
            '@c975l/ui-bundle/handlers.js' => [
                'path' => 'assets/js/handlers.js',
            ],
            // No entrypoint, same as handlers.js: the voice of the browser, imported by name from an app's own controller reading a text aloud
            '@c975l/ui-bundle/speech.js' => [
                'path' => 'assets/js/speech.js',
            ],
        ];
    }
}
