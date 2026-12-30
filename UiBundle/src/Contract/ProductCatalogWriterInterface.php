<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Contract;

use c975L\UiBundle\Model\CatalogProduct;
use c975L\UiBundle\Model\CatalogProductItem;

// Implemented by the shop to sell another bundle's catalog files, via an optional interface; files are copied, never shared
interface ProductCatalogWriterInterface
{
    // Finds or creates the product by $product->key, then finds or creates items; unlisted items are hidden, never deleted, as orders use them
    public function write(CatalogProduct $product): void;

    // Every item holding a file, with its id, its slug and its product's - what a one-shot import into the catalog reads
    /** @return list<CatalogProductItem> */
    public function itemsWithFile(): array;

    // Stamps the keys a one-shot import matched an item and its product to, so that the next write() finds them rather than creating them anew
    public function setKeys(int $itemId, string $productKey, string $itemKey): void;
}
