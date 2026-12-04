<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Templates;

use c975L\UiBundle\Service\MindMapLayout;
use c975L\UiBundle\Twig\MindMapExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Bridge\Twig\Extension\TranslationExtension;
use Twig\Environment;
use Twig\Extension\AttributeExtension;
use Twig\Loader\FilesystemLoader;
use Twig\RuntimeLoader\FactoryRuntimeLoader;

// The mind map and the drawer game, drawn from the data a block holds: what their controllers and a PDF engine read off the markup
class MindMapFileDrawerMarkupTest extends TestCase
{
    private const array MAP = [
        'title' => 'item-1',
        'root' => 'item-2',
        'branches' => [['label' => 'item-3', 'leaves' => "leaf-1\nleaf-2"], ['label' => 'item-4', 'leaves' => '']],
    ];

    // A page section carrying its controller, the star drawn in currentColor with fills written as attributes for a PDF engine, and the dialog it opens in
    public function testTheMapIsASectionDrawnForThePageAndForPaper(): void
    {
        $html = $this->render('MindMap', self::MAP + ['anchor_id' => 'map-1']);

        $this->assertStringContainsString('<section class="block-section mind-map" data-controller="ui-mind-map-zoom" id="map-1">', $html);
        $this->assertStringContainsString('<h2 class="section-title">item-1</h2>', $html);
        $this->assertStringContainsString('data-action="click->ui-mind-map-zoom#open keydown.enter->ui-mind-map-zoom#open"', $html);
        $this->assertStringContainsString('class="mind-map__branch" fill="currentColor"', $html);
        $this->assertStringContainsString('data-ui-mind-map-zoom-target="stage"', $html);
        $this->assertStringContainsString('>leaf-2</tspan>', $html);
    }

    // Each node in reading order, a branch then its leaves, in data-order and never in a style attribute a nonced style-src drops
    public function testTheNodesAreNumberedInReadingOrderWithoutAStyleAttribute(): void
    {
        $html = $this->render('MindMap', self::MAP);

        preg_match_all('/class="mind-map__trunk mind-map__node" data-order="(\d+)"/', $html, $trunks);
        $this->assertSame(['1', '4'], $trunks[1]);
        $this->assertStringNotContainsString('style="', $html);
    }

    // Nothing at all rather than a centre alone, a map with no branch having nothing to draw
    public function testAMapWithNoBranchRendersNothing(): void
    {
        $this->assertSame('', trim($this->render('MindMap', ['root' => 'item-2', 'branches' => [['label' => ' ']]])));
    }

    // Without javascript the file to rename sits under its starting name among the others, sorted by name; the controller reads the date, the extension and its four messages off the section
    public function testTheDrawerListsTheFilesSortedWithTheOneToRename(): void
    {
        $html = $this->render('FileDrawer', ['title' => 'item-1', 'instructions' => 'text-1', 'files' => "b-item.odt\n\na-item.ods\n", 'name' => 'c item.JPG', 'date' => '2026-07-14']);

        $this->assertStringContainsString('data-controller="ui-file-drawer" data-ui-file-drawer-date-value="2026-07-14" data-ui-file-drawer-extension-value="jpg"', $html);
        preg_match_all('#<li class="file-drawer__file( is-mine)?"[^>]*>([^<]+)</li>#', $html, $files);
        $this->assertSame(['a-item.ods', 'b-item.odt', 'c item.JPG'], $files[2]);
        $this->assertSame(['', '', ' is-mine'], $files[1]);
    }

    // No game without files nor a file to rename
    public function testADrawerWithNothingToSortRendersNothing(): void
    {
        $this->assertSame('', trim($this->render('FileDrawer', ['files' => '', 'name' => 'item.jpg'])));
        $this->assertSame('', trim($this->render('FileDrawer', ['files' => 'item.odt'])));
    }

    private function render(string $template, array $context): string
    {
        $loader = new FilesystemLoader(\dirname(__DIR__, 2) . '/templates');
        $loader->addPath(\dirname(__DIR__, 2) . '/templates', 'c975LUi');
        $twig = new Environment($loader, ['strict_variables' => true]);
        $twig->addExtension(new TranslationExtension());
        $twig->addExtension(new AttributeExtension(MindMapExtension::class));
        $twig->addRuntimeLoader(new FactoryRuntimeLoader([MindMapExtension::class => static fn (): MindMapExtension => new MindMapExtension(new MindMapLayout())]));

        return $twig->render('blocks/' . $template . '.html.twig', $context + ['block' => ['id' => 1]]);
    }
}
