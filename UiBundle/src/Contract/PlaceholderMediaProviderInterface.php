<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Contract;

// Implement to serve block showcase placeholder media from the hosting site instead of UiBundle shipping it
interface PlaceholderMediaProviderInterface
{
    // Root-relative web paths without leading "/", empty keys skipped; "images" pool, "keyed_images" per named thing, "font" keeps its file name
    /** @return array{images?: list<string>, keyed_images?: array<string, list<string>>, video?: string, video_embed?: string, audio?: string, document?: string, font?: string} */
    public function getPlaceholderMedia(): array;
}
