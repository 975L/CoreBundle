<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Contract;

// Rewrites a link into the page's reading language so visitors aren't sent back; without an implementation links stay as stored
interface InternalLinkLocalizerInterface
{
    // The value in the current language, unchanged if unrecognised: external url, anchor, mailto, untranslated page or writing language
    public function localize(string $value): string;
}
