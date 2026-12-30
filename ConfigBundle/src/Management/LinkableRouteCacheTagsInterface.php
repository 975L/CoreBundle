<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Management;

// Cache tags for per-row link providers, so entries and menu items are cached until a row is saved
interface LinkableRouteCacheTagsInterface
{
    /** @return string[] */
    public function getLinkableRouteCacheTags(): array;
}
