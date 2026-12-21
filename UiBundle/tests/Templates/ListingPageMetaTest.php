<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Templates;

use c975L\UiBundle\Twig\TrixExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Twig\Environment;
use Twig\Loader\ArrayLoader;
use Twig\TwigFilter;

// Every page of a listing carried page 1's title and description, so a search engine folded "?p=2" into page 1 as a duplicate despite its own canonical. The statements are read out of layout.html.twig itself, so this checks the template that ships and not a copy of it
class ListingPageMetaTest extends TestCase
{
    // The layout's page suffix, title and description statements, rendered on their own with the page number in the query
    /**
     * @param string|list<string>|null $page
     *
     * @return list<string>
     */
    private function render(string | array | null $page, string $title, string $summary, string $siteName = 'Site'): array
    {
        $layout = (string) file_get_contents(dirname(__DIR__, 2) . '/templates/layout.html.twig');
        $statements = [];
        foreach (['listingPage', 'pageSuffix', 'pageTitle', 'metaDescription'] as $name) {
            $this->assertGreaterThan(
                0,
                preg_match_all('/\{% set ' . $name . ' = .*? %\}/', $layout, $matches),
                sprintf('"%s" is no longer set on one line in layout.html.twig, this test can no longer read it.', $name)
            );
            $statements = [...$statements, ...$matches[0]];
        }

        $twig = new Environment(new ArrayLoader([
            'meta' => implode('', $statements) . '{{ pageTitle }}|{{ metaDescription }}|{{ title }}',
        ]));
        $twig->addFilter(new TwigFilter('trans', static fn (string $key, array $parameters): string => strtr('page %page%', $parameters)));
        $trix = new TrixExtension();
        $twig->addFilter(new TwigFilter('plain_text', $trix->plainText(...)));
        $twig->addFilter(new TwigFilter('excerpt', $trix->excerpt(...)));

        $request = new Request(null === $page ? [] : ['p' => $page]);

        return explode('|', $twig->render('meta', [
            'app' => ['request' => $request],
            'title' => $title,
            'summarySocialNetwork' => $summary,
            'siteName' => $siteName,
        ]));
    }

    // No page, page 1 or anything that is not a page number, an array included, leaves the wording as it was
    public function testTheFirstPageKeepsItsWording(): void
    {
        foreach ([null, '1', '', 'abc', '0', '-2', ['2']] as $page) {
            $this->assertSame(['Items - Site', 'All the items.', 'Items'], $this->render($page, 'Items', 'All the items.'));
        }
    }

    // Page 3 ends the title before the site name, and the description, with its number
    public function testAFollowingPageNamesItsNumber(): void
    {
        $this->assertSame(
            ['Items – page 3 - Site', 'All the items. – page 3', 'Items'],
            $this->render('3', 'Items', 'All the items.')
        );
    }

    // The heading block prints "title" as the h1, which stays the same on every page
    public function testTheHeadingTitleIsLeftAlone(): void
    {
        $this->assertSame('Items', $this->render('2', 'Items', 'Summary')[2]);
    }

    // A long summary is cut before the suffix, so the description stays within 160 characters and keeps its page number
    public function testALongSummaryKeepsThePageNumber(): void
    {
        $description = $this->render('12', 'Items', str_repeat('word ', 60))[1];

        $this->assertStringEndsWith(' – page 12', $description);
        $this->assertLessThanOrEqual(160, mb_strlen($description));
    }
}
