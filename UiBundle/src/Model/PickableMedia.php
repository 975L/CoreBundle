<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Model;

// File offered for reuse by PickableMediaProviderInterface, root-relative paths, source type and id null without content
final class PickableMedia
{
    public function __construct(
        public readonly string $path,
        public readonly string $title,
        public readonly string $mimeType,
        public readonly ?string $thumbnailPath = null,
        public readonly ?string $sourceType = null,
        public readonly ?string $sourceId = null,
    ) {
    }
}
