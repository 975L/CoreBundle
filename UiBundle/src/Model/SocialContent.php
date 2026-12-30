<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Model;

// Content to publish, with both imagePath for Bluesky's byte upload and imageUrl for Meta to download
final class SocialContent
{
    /**
     * @param array<string, string> $variables What the post text may carry beside title and url ("category", "description"...), each one replacing its "{name}" in the site's template
     * @param ?string               $locale    The language the content is written in ("fr", "en"), null when the source does not know it - the site's default language then
     */
    public function __construct(
        public readonly string $sourceId,
        public readonly string $title,
        public readonly string $url,
        public readonly ?string $imagePath = null,
        public readonly ?string $imageUrl = null,
        public readonly ?string $imageAlt = null,
        public readonly array $variables = [],
        public readonly ?string $locale = null,
    ) {
    }
}
