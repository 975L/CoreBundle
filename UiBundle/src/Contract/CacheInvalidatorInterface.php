<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Contract;

// Implement to empty your own rendered or query caches with the block cache, stale after releases; must not call BlockCacheInvalidator
interface CacheInvalidatorInterface
{
    public function invalidate(): void;
}
