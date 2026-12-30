<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Registry;

use c975L\UiBundle\Contract\FontProviderInterface;

class FontRegistry
{
    /** @var FontProviderInterface[] */
    private array $providers = [];

    public function addProvider(FontProviderInterface $provider): void
    {
        $this->providers[] = $provider;
    }

    // Font families from every provider, an empty array making the caller fall back
    public function getFonts(): array
    {
        $fonts = [];
        foreach ($this->providers as $provider) {
            $fonts = [...$fonts, ...$provider->getFonts()];
        }

        $fonts = array_values(array_unique($fonts));
        sort($fonts);

        return $fonts;
    }
}
