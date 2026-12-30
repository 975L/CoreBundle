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

// Implement to turn wishlist rows (name and id) into displayable items; unimplemented kinds are simply not shown
interface FavoriteItemProviderInterface
{
    /**
     * @param string $ownerType the short stable string the implementing bundle stores its favourites under ("shop_product", "book"...), round-tripped verbatim
     */
    public function supports(string $ownerType): bool;

    // Returns CollectionItems for the ids, all at once to avoid per-entry queries, leaving out what visitors may not see
    /**
     * @param int[] $ownerIds
     *
     * @return array<int, CollectionItem> keyed by owner id, ids with nothing to show being absent
     */
    public function getItems(string $ownerType, array $ownerIds): array;
}
