<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Contract;

// Implement to add the business's profile urls (Google listing, social accounts) to the "sameAs" of the "contact_details" graph; auto-discovered
interface SameAsProviderInterface
{
    // Absolute urls, in whatever order; the registry drops the empty ones and de-duplicates across providers
    /** @return string[] */
    public function getSameAs(): array;
}
