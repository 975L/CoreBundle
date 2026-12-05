<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Registry;

use c975L\UiBundle\Contract\PageSectionProviderInterface;
use c975L\UiBundle\Model\PageSection;
use c975L\UiBundle\Registry\PageSectionRegistry;
use PHPUnit\Framework\TestCase;

class PageSectionRegistryTest extends TestCase
{
    // Every provider is asked for the page and the thing shown, its sections kept in the providers' order and a key given twice kept from the first
    public function testTheSectionsOfEveryProviderAreGatheredOnce(): void
    {
        $subject = new \stdClass();
        $asked = [];
        $registry = new PageSectionRegistry([
            $this->provider([new PageSection('item-1', 'Item 1', 'item-1.html.twig')], $asked),
            $this->provider([new PageSection('item-1', 'Item 1 again', 'other.html.twig'), new PageSection('item-2', 'Item 2', 'item-2.html.twig', after: 'item-1')], $asked),
        ]);

        $sections = $registry->sectionsFor('catalog', $subject, 'fr');

        $this->assertSame(['Item 1', 'Item 2'], array_map(static fn (PageSection $section): string => $section->label, $sections));
        $this->assertSame([['catalog', $subject, 'fr'], ['catalog', $subject, 'fr']], $asked);
    }

    public function testNoProviderAddsNoSection(): void
    {
        $this->assertSame([], new PageSectionRegistry([])->sectionsFor('catalog', new \stdClass(), 'fr'));
    }

    /**
     * @param list<PageSection>  $sections
     * @param list<array<mixed>> $asked
     */
    private function provider(array $sections, array &$asked): PageSectionProviderInterface
    {
        $provider = $this->createStub(PageSectionProviderInterface::class);
        $provider->method('getPageSections')->willReturnCallback(function (string $page, object $subject, string $locale) use ($sections, &$asked): array {
            $asked[] = [$page, $subject, $locale];

            return $sections;
        });

        return $provider;
    }
}
