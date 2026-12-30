<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Service;

use Symfony\Component\String\Slugger\SluggerInterface;

// Slugifies and suffixes -2, -3 until free, static so bundles can share it
class UniqueSlug
{
    // $collides tells whether a candidate is taken, the uniqueness scope being the caller's
    public static function build(SluggerInterface $slugger, string $base, callable $collides): string
    {
        $slug = strtolower($slugger->slug($base)->toString());
        $candidate = $slug;
        for ($i = 2; $collides($candidate); ++$i) {
            $candidate = $slug . '-' . $i;
        }

        return $candidate;
    }
}
