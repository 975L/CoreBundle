<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Model;

// A section a provider adds to a display page (see PageSectionProviderInterface): its stable key, its name and anchor already in the page's language, the section of the page it comes right after (the page's end when null or unknown), the fragment it prints with the variables it needs, whether it is offered in the page's opening, and whether the page may hold it in its cache - true only when the fragment prints nothing of one visitor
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
