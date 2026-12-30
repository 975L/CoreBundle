<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Contract;

use c975L\UiBundle\Entity\Media;

// Lets bundles declare where their entities use a Media (auto-discovered)
interface MediaUsageProviderInterface
{
    // "binned" marks a soft-deleted owner, hiding the media from gallery and svg-fonts yet not deletable; omitted means no verdict
    /**
     * @param Media[] $medias the Media rows to resolve, already loaded by the caller (avoids every provider re-querying them)
     *
     * @return array<int, list<array{label: string, url: ?string, binned?: bool}>> usages keyed by Media id, only for medias this provider recognizes as its own
     */
    public function getUsages(array $medias): array;
}
