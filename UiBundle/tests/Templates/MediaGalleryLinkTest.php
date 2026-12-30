<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Templates;

use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

// Checks the shipped expression for thumbnail links, since default row action sent site-wide graphics to an empty detail page
class MediaGalleryLinkTest extends TestCase
{
    private function openingTag(): string
    {
        $template = (string) file_get_contents(\dirname(__DIR__, 2) . '/templates/management/media_index.html.twig');

        $this->assertSame(
            1,
            preg_match('/(\{% set siteGraphicUrl .*?<a.*?class="management-media-grid__item.*?>)/s', $template, $matches),
            'The gallery thumbnail link is no longer written as a url set right before its own tag, this test can no longer read it.'
        );

        return $matches[1];
    }

    private function render(array $context): string
    {
        return trim(new Environment(new ArrayLoader(['link' => $this->openingTag()]))->render('link', $context));
    }

    // A site-wide graphic (role set) is read-only here: its thumbnail opens SiteGraphicCrudController, the only screen editing it
    public function testASiteGraphicLinksToItsOwnEditScreen(): void
    {
        $tag = $this->render([
            'media' => ['id' => 7],
            'entity' => ['defaultActionUrl' => null],
            'site_graphic_urls' => [7 => '/management/site-graphic/edit?entityId=7'],
        ]);

        $this->assertSame('<a href="/management/site-graphic/edit?entityId=7" class="management-media-grid__item management-media-grid__item--site-graphic">', $tag);
    }

    // A block media is edited from the library itself, so it keeps EasyAdmin's own default row action
    public function testABlockMediaKeepsTheDefaultRowAction(): void
    {
        $tag = $this->render([
            'media' => ['id' => 8],
            'entity' => ['defaultActionUrl' => '/management/media/edit?entityId=8'],
            'site_graphic_urls' => [7 => '/management/site-graphic/edit?entityId=7'],
        ]);

        $this->assertSame('<a href="/management/media/edit?entityId=8" class="management-media-grid__item">', $tag);
    }

    // Admins without graphic edit rights get no url and no default action, so the thumbnail is plain content, not a 403 link
    public function testAThumbnailWithNoUrlIsNotALinkAtAll(): void
    {
        $tag = $this->render([
            'media' => ['id' => 7],
            'entity' => ['defaultActionUrl' => null],
            'site_graphic_urls' => [],
        ]);

        $this->assertSame('<a class="management-media-grid__item">', $tag);
    }

    // The guided project highlights "alt" and "credits", absent from SiteGraphicCrudController, so its thumbnails are excluded
    public function testTheGuidedProjectExcludesTheSiteGraphicThumbnails(): void
    {
        $tag = $this->render([
            'media' => ['id' => 7],
            'entity' => ['defaultActionUrl' => null],
            'site_graphic_urls' => [7 => '/management/site-graphic/edit?entityId=7'],
        ]);

        $this->assertStringContainsString('management-media-grid__item--site-graphic', $tag);
        $this->assertStringContainsString(
            ':not(.management-media-grid__item--site-graphic)',
            (string) file_get_contents(\dirname(__DIR__, 2) . '/src/Management/UiGuidedProjectProvider.php')
        );
    }
}
