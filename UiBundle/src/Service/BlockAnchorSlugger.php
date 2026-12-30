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

// Derives the anchor slug, typed value over title; the "-{block.id}" suffix is added at render as there's no id yet
class BlockAnchorSlugger
{
    public function __construct(private readonly SluggerInterface $slugger)
    {
    }

    public function slugify(?string $anchor, ?string $fallback): ?string
    {
        // strip_tags: the title fallback may come from a TrixEditorType field (e.g. HeroType's rich-text title), whose inline markup must not leak into the slug as stray words
        $source = '' !== trim((string) $anchor) ? $anchor : strip_tags((string) $fallback);

        return '' !== trim($source) ? strtolower($this->slugger->slug($source)->toString()) : null;
    }
}
