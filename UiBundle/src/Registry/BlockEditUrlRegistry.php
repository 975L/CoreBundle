<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Registry;

use c975L\UiBundle\Contract\BlockEditUrlProviderInterface;
use c975L\UiBundle\Service\SharedBlockEditUrl;

class BlockEditUrlRegistry
{
    /** @var BlockEditUrlProviderInterface[] */
    private array $providers = [];

    // Optional so a registry built by hand keeps working: without it a pointer's button opens its page like any other block
    public function __construct(private readonly ?SharedBlockEditUrl $sharedBlockEditUrl = null)
    {
    }

    public function addProvider(BlockEditUrlProviderInterface $provider): void
    {
        $this->providers[] = $provider;
    }

    // Merges providers' edit URLs, skipping a failing one, as a stale admin route cache would 500 public pages for editors
    public function getEditUrls(array $blocks): array
    {
        // A "shared_block" pointer is edited on its shared block's screen, whichever owner carries it - laid first, so no owner's url replaces it
        try {
            $urls = $this->sharedBlockEditUrl?->getEditUrls($blocks) ?? [];
        } catch (\Throwable) {
            $urls = [];
        }

        foreach ($this->providers as $provider) {
            try {
                $urls += $provider->getEditUrls($blocks);
            } catch (\Throwable) {
                continue;
            }
        }

        return $urls;
    }
}
