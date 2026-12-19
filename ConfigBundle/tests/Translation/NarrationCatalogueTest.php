<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Translation;

use c975L\ConfigBundle\Test\NarrationCatalogueTestCase;

// The bundle's narrations against its catalogues (see ConfigBundle's README, "NarrationCatalogueTestCase")
class NarrationCatalogueTest extends NarrationCatalogueTestCase
{
    protected function bundleDirectory(): string
    {
        return \dirname(__DIR__, 2);
    }

    protected function domain(): string
    {
        return 'config';
    }

    // Read off a source rather than off a provider: a step left out, or read twice, would pass the two tests above unseen
    public function testTheKeysOfAProjectAreDerivedLikeTheProviderDoes(): void
    {
        $source = <<<'PHP'
            private function first(): array
            {
                $steps = [['key' => 'open', 'url' => 'x'], ['key' => 'silent', 'narration' => null]];
                $steps[] = ['key' => 'own', 'narration' => 'narration.written_out'];

                return self::project('catalog', 10, null, $steps);
            }

            private function second(): array
            {
                return self::project('item', 20, null, [['key' => 'open']]);
            }

            private function menu(): array
            {
                return ['key' => 'elsewhere', 'narration' => 'narration.menu_item'];
            }
            PHP;

        $this->assertSame([
            'narration.written_out',
            'narration.menu_item',
            'narration.guided_step_catalog_open',
            'narration.guided_step_item_open',
        ], self::narrationKeys($source));
    }
}
