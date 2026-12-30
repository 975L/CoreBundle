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
use c975L\UiBundle\Registry\CollectionSourceRegistry;

// Collection html follows its source's items, so entries are tagged with the source's tags and invalidated by their bundle
class CollectionBlockCacheTagProvider implements BlockCacheTagProviderInterface
{
    public function __construct(private readonly CollectionSourceRegistry $sourceRegistry)
    {
    }

    public function getCacheTagResolvers(): array
    {
        // Both kinds read the very same two fields off their own data, a "collection_entry" being one item of the listing a "collection" shows whole
        return ['collection' => $this->resolve(...), 'collection_entry' => $this->resolve(...)];
    }

    // Renders live when a source has no tag or uses a "detailPage"; random order keeps the source's html and draws each render
    private function resolve(Block $block): ?array
    {
        $data = $block->getData();
        $source = $data['source'] ?? null;

        if (null === $source || null !== ($data['detailPage'] ?? null) || 'random' === ($data['order'] ?? null)) {
            return null;
        }

        $tags = $this->sourceRegistry->cacheTags($source);

        return [] !== $tags ? $tags : null;
    }
}
