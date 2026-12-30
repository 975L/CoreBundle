<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Service;

// Language the current screen writes, for form theme blocks that can't receive form options
class TranslationFormContext
{
    private ?string $locale = null;

    public function set(?string $locale): void
    {
        $this->locale = $locale;
    }

    public function get(): ?string
    {
        return $this->locale;
    }
}
