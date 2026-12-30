<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Service;

use c975L\UiBundle\Contract\BlockCacheTagProviderInterface;
use c975L\UiBundle\Entity\Block;

// Tag of map and contact renders, invalidated by MapSettingsCacheListener when "ui-map-" configs change
class MapCacheTagProvider implements BlockCacheTagProviderInterface
{
    public const string CACHE_TAG = 'ui_map_settings';

    public function getCacheTagResolvers(): array
    {
        return [
            'map' => static fn (Block $block): array => [self::CACHE_TAG],
            'contact_details' => static fn (Block $block): array => [self::CACHE_TAG],
        ];
    }
}
