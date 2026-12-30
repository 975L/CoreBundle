<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Video;

// Platform, video id and carried query params from a pasted url; the embed url is rebuilt on demand so url scheme changes leave nothing stale
final readonly class ResolvedVideo
{
    public function __construct(
        public VideoPlatform $platform,
        public string $id,
        public array $carriedParams = [],
    ) {
    }

    public function embedUrl(): string
    {
        return $this->platform->embedUrl($this->id, $this->carriedParams);
    }

    // The platform watch page for the video, including the carried params without which playlists and unlisted videos have no working address
    public function watchUrl(): string
    {
        return $this->platform->watchUrl($this->id, $this->carriedParams);
    }

    // Empty for every platform serving no guessable still - which is also how a caller knows not to offer the import at all (see VideoIframeType)
    public function posterUrls(): array
    {
        return $this->platform->posterUrls($this->id);
    }
}
