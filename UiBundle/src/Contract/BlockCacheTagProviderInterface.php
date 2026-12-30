<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Contract;

use c975L\UiBundle\Entity\Block;

// Implement to add cache tags for blocks depending on outside data, as invalidation only covers "block_{id}" and needs its own elsewhere
interface BlockCacheTagProviderInterface
{
    // Extra cache tags per kind, or null to not cache that block at all, a veto BlockCacheTagResolver propagates up containers
    /** @return array<string, callable(Block): ?string[]> block kind => resolver */
    public function getCacheTagResolvers(): array;
}
