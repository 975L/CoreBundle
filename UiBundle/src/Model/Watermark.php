<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Model;

use Imagine\Image\ImageInterface;

// Logo resolved once per upload so derivatives never differ on borderline corners; sizes are percentages, not pixels
final class Watermark
{
    public function __construct(
        public readonly ImageInterface $logo,
        public readonly string $position,
        public readonly float $width,
        public readonly float $margin,
    ) {
    }
}
