<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Contract;

// Stamps a logo corner on each derivative, choosing the light or dark one by the corner's luminance
interface VichWatermarkableInterface extends VichImageResizableInterface
{
    public const POSITION_TOP_LEFT = 'top-left';
    public const POSITION_TOP_RIGHT = 'top-right';
    public const POSITION_BOTTOM_RIGHT = 'bottom-right';
    public const POSITION_BOTTOM_LEFT = 'bottom-left';

    public const POSITIONS = [
        self::POSITION_TOP_LEFT,
        self::POSITION_TOP_RIGHT,
        self::POSITION_BOTTOM_RIGHT,
        self::POSITION_BOTTOM_LEFT,
    ];

    /**
     * @return bool false leaves every derivative untouched, whatever the site has uploaded as a logo - a screenshot or a press photo is nobody's to sign
     */
    public function wantsWatermark(): bool;

    /**
     * @return string|null one of POSITIONS, or null to take the corner set site-wide
     */
    public function getWatermarkPosition(): ?string;
}
