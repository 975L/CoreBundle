<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Model;

// One collection source entry, with a resolved imageUrl string; slug only for a detail link, else the title is plain text
final class CollectionItem
{
    /**
     * @param array<string, mixed> $data Whatever else the source has to say about this item, merged into the rendered block's own data the same way a stored Block carries its editor's input - which is what keeps this constructor from growing a property per prop the Card happens to accept ("eyebrow", "rating", "stats", "class", and the next one after them). Keys the item's template knows are rendered, the rest are simply carried; the fixed arguments above always win over a key of the same name (see CollectionRuntime::renderItems())
     */
    public function __construct(
        public readonly string $title,
        public readonly ?string $description = null,
        public readonly ?string $imageUrl = null,
        public readonly ?string $url = null,
        public readonly ?string $buttonLabel = null,
        public readonly ?string $buttonIcon = null,
        public readonly ?string $slug = null,
        public readonly array $data = [],
    ) {
    }
}
