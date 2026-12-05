<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Registry;

use c975L\UiBundle\Contract\PageSectionProviderInterface;
use c975L\UiBundle\Model\PageSection;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

// The sections every provider adds to one display page, for the bundle owning the page to lay among its own (see PageSectionProviderInterface)
class PageSectionRegistry
{
    /** @param iterable<PageSectionProviderInterface> $providers */
    public function __construct(
        #[AutowireIterator(PageSectionProviderInterface::TAG)]
        private readonly iterable $providers,
    ) {
    }

    // Every provider's sections for that page and thing, in the providers' order, a key given twice kept once
    /** @return list<PageSection> */
    public function sectionsFor(string $page, object $subject, string $locale): array
    {
        $sections = [];
        foreach ($this->providers as $provider) {
            foreach ($provider->getPageSections($page, $subject, $locale) as $section) {
                $sections[$section->key] ??= $section;
            }
        }

        return array_values($sections);
    }
}
