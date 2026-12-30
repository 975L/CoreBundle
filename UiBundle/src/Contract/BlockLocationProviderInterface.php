<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Contract;

use c975L\UiBundle\Entity\Block;

// Tells where a Block sits for site-wide block listings; without a provider it is listed with no location (auto-discovered)
interface BlockLocationProviderInterface
{
    /**
     * @param Block[] $blocks the Block rows to resolve, already loaded by the caller
     *
     * @return array<int, array{label: string, url: ?string, published: bool, membersOnly?: bool}> locations keyed by Block id, only for blocks this provider recognizes as its own - "url" being the public address the block is reachable at, null when it has none (unpublished owner, site url not configured yet), "membersOnly" telling an owner only signed-in members can open
     */
    public function getLocations(array $blocks): array;
}
