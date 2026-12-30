<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Management;

// Implement so offences in rendered HTML link back to the screen that fixes them, auto-tagged
interface ContentOffenceLocatorInterface
{
    // Whether $source (the 'source' of the analyzer entry that produced this url, e.g. a Page) is one of this locator's own - the registry asks every locator, so each has to recognize what it can act on.
    public function supports(object $source): bool;

    /**
     * @return array{label: string, editUrl: string}|null the screen holding the image at $src, null when nothing claims it (a theme image, a logo)
     */
    public function locateImage(object $source, string $src): ?array;

    /**
     * @return array{label: string, editUrl: string}|null the screen holding the link to $href, null when nothing claims it
     */
    public function locateLink(object $source, string $href): ?array;
}
