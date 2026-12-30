<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Model;

// Section a PageSectionProvider adds to a page, cacheable only if the fragment prints nothing visitor-specific
final readonly class PageSection
{
    /** @param array<string, mixed> $context */
    public function __construct(
        public string $key,
        public string $label,
        public string $template,
        public array $context = [],
        public ?string $after = null,
        public ?string $anchor = null,
        public ?string $intro = null,
        public bool $offered = true,
        public bool $cacheable = false,
    ) {
    }
}
