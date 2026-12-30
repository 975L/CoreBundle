<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Contract;

use c975L\UiBundle\Model\PageSection;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

// Implement to add a section to another bundle's display page, omitted when empty for that thing; autoconfigured
#[AutoconfigureTag(self::TAG)]
interface PageSectionProviderInterface
{
    public const string TAG = 'c975l.ui.page_section_provider';

    // The sections this provider adds to one display page, none for a page or a thing it has nothing for
    /**
     * @param string $page    the kind of page, as the bundle owning it names it ("book", "shop_product", "crowdfunding")
     * @param object $subject the thing the page shows
     * @param string $locale  the language the page is read in
     *
     * @return iterable<PageSection>
     */
    public function getPageSections(string $page, object $subject, string $locale): iterable;
}
