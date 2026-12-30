<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Service;

// Disables the block cache during page previews, so fresh content shows and preview-route links never leak to visitors
class BlockRenderContext
{
    private bool $cacheDisabled = false;

    public function disableCache(): void
    {
        $this->cacheDisabled = true;
    }

    public function isCacheDisabled(): bool
    {
        return $this->cacheDisabled;
    }
}
