<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Registry;

use c975L\UiBundle\Contract\InternalLinkLocalizerInterface;

// Each bundle rewrites the urls it recognises; with none registered links stay as stored
class InternalLinkLocalizerRegistry
{
    /** @var InternalLinkLocalizerInterface[] */
    private array $providers = [];

    // Called once per provider by ProviderPass
    public function addProvider(InternalLinkLocalizerInterface $provider): void
    {
        $this->providers[] = $provider;
    }

    // Chained rather than first-wins: a rich text holds links of several bundles at once, and each one only rewrites its own
    public function localize(string $value): string
    {
        foreach ($this->providers as $provider) {
            $value = $provider->localize($value);
        }

        return $value;
    }
}
