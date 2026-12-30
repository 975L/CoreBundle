<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Contract;

use c975L\UiBundle\Model\CollectionItem;

// Implement to expose another bundle's entities to the "collection" block without it depending on that bundle; auto-discovered
interface CollectionSourceProviderInterface
{
    // Optional source keys: "count" total, "detail" item urls (null is 404), "cacheTags" for caching, "itemTemplate" per item
    /** @return array<string, array{label: string, count?: callable(): int, items: callable(?int): iterable<CollectionItem>, detail?: ?callable(string): ?array<string, mixed>, cacheTags?: string[], itemTemplate?: string}> unique source key (e.g. "site.collection.projects") => source */
    public function getSources(): array;
}
