<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Management;

// Implement to list your bundle's urls with no entity behind them in "Descriptions d'urls", collected by c975l:url-metadata:sync; paths only, never their texts
interface UrlMetadataProviderInterface
{
    // Absolute paths without the domain ("/animaux"), one per page and not per route; return [] when there is nothing to declare
    /** @return list<string> */
    public function getUrlMetadataPaths(): array;
}
