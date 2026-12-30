<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Contract;

// Suggests site pages and sections for block link fields; without an implementation only typed addresses are accepted
interface LinkTargetProviderInterface
{
    /** @return array<string, string> label => value stored in the field, e.g. "Services → Our offer" => "page:12#offer-34" */
    public function linkTargets(): array;
}
