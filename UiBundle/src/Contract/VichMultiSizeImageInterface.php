<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Contract;

// Adds thumbnail and highres derivatives of an upload, while getImageWidth() still governs the stored medium file
interface VichMultiSizeImageInterface extends VichImageResizableInterface
{
    /**
     * @return int the longest side in pixels of the "-thumb.webp" derivative, which keeps the image's own proportions - a square tile is then a "object-fit: cover" away, where a file cropped square could never give the cut pixels back; 0 for an entity no grid shows, which then gets no thumbnail at all
     */
    public function getThumbnailSize(): int;

    /**
     * @return int the width in pixels of the "-highres.webp" derivative, capped at the original's own width so it is never upscaled
     */
    public function getHighresWidth(): int;
}
