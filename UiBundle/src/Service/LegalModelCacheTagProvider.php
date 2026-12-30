<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Service;

use c975L\ConfigBundle\Repository\HealthCheckResultRepository;
use c975L\UiBundle\Contract\BlockCacheTagProviderInterface;
use c975L\UiBundle\Entity\Block;

// Extra tag since legal renders bake in site configs that change without any Block event
class LegalModelCacheTagProvider implements BlockCacheTagProviderInterface
{
    public const CACHE_TAG = 'legal_placeholders';

    // The model printing what the health checks last saw (see SecurityMeasures), which goes stale with their results
    private const string MEASURED_MODEL = 'france/data-security';

    public function getCacheTagResolvers(): array
    {
        return [
            'legal_model' => static fn (Block $block): array => self::MEASURED_MODEL === ($block->getData()['model'] ?? null)
                ? [self::CACHE_TAG, HealthCheckResultRepository::CACHE_TAG]
                : [self::CACHE_TAG],
        ];
    }
}
