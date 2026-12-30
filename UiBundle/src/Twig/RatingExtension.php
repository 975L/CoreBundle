<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Twig;

use c975L\UiBundle\Listener\RatingCacheListener;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

// Dependency-free like CollectionExtension: the RatingRuntime aggregate query is built only when a template first asks for a rating
class RatingExtension extends AbstractExtension
{
    #[\Override]
    public function getFunctions(): array
    {
        return [
            new TwigFunction('ui_rating', [RatingRuntime::class, 'rating']),
            new TwigFunction('ui_ratings', [RatingRuntime::class, 'ratings']),
            new TwigFunction('ui_rating_cache_tag', RatingCacheListener::cacheTag(...)),
            new TwigFunction('ui_rating_type_cache_tag', RatingCacheListener::typeCacheTag(...)),
        ];
    }
}
