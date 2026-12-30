<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Contract;

// Implement to show a site search result as your own card (e.g. product with price and basket button); auto-discovered (ProviderPass)
interface AiSearchCardProviderInterface
{
    // Renders the cards of all sources at once, live so price and stock are current; urls the visitor may not see stay plain links
    /**
     * @param list<string> $urls absolute, as the index holds them
     *
     * @return array<string, string> html keyed by url, urls this bundle doesn't own being absent
     */
    public function renderCards(array $urls): array;
}
