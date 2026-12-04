<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Assets;

use c975L\UiBundle\Testing\JsCase;
use PHPUnit\Framework\Attributes\Group;

// assets/js/mind-map-zoom.js over the markup templates/blocks/MindMap.html.twig writes: a native <dialog> really opening, the drawing really copied into it and really scaled, through the rule of a <style> element since a nonced style-src drops an inline style
#[Group('browser')]
class MindMapZoomBehaviourTest extends JsCase
{
    private const string MARKUP = '<section class="mind-map" data-controller="ui-mind-map-zoom">
            <svg class="mind-map__star" data-action="click->ui-mind-map-zoom#open" tabindex="0" viewBox="0 0 100 100" aria-labelledby="mind-map-1">
                <title id="mind-map-1">item-1</title>
                <path class="mind-map__node" data-order="1" d="M0 0 L10 10"/>
                <g class="mind-map__node" data-order="2"><text>item-2</text></g>
            </svg>
            <dialog class="mind-map__dialog" data-ui-mind-map-zoom-target="dialog">
                <button type="button" data-action="ui-mind-map-zoom#zoomIn">+</button>
                <button type="button" data-action="ui-mind-map-zoom#reset">1:1</button>
                <button type="button" data-action="ui-mind-map-zoom#close">x</button>
                <div class="mind-map__stage" data-ui-mind-map-zoom-target="stage"></div>
            </dialog>
        </section>';

    // A click on the star opens it over the page, a copy of it in the dialog that neither reopens nor reads its title twice, zoomed by the buttons and set back by the reset
    public function testTheStarOpensOverThePageAndZooms(): void
    {
        $zoom = $this->observe(
            self::MARKUP,
            ['ui-mind-map-zoom' => 'mind-map-zoom'],
            'root.querySelector(".mind-map__star").dispatchEvent(new MouseEvent("click", { bubbles: true }));
             const dialog = root.querySelector("dialog");
             const copy = dialog.querySelector(".mind-map__stage svg");
             const opened = { open: dialog.open, copied: null !== copy, action: copy?.getAttribute("data-action") ?? null, labelled: copy?.getAttribute("aria-labelledby") ?? null };
             dialog.querySelector("[data-action$=\"#zoomIn\"]").click();
             const zoomed = getComputedStyle(copy).transform;
             dialog.querySelector("[data-action$=\"#reset\"]").click();
             const reset = getComputedStyle(copy).transform;
             dialog.querySelector("[data-action$=\"#close\"]").click();

             return { opened, zoomed, reset, closed: !dialog.open, copies: dialog.querySelectorAll("svg").length };'
        );

        $this->assertSame(['open' => true, 'copied' => true, 'action' => null, 'labelled' => null], $zoom['opened']);
        $this->assertStringStartsWith('matrix(1.5, 0, 0, 1.5,', $zoom['zoomed'], 'The zoom button leaves the drawing at its size.');
        $this->assertSame('matrix(1, 0, 0, 1, 0, 0)', $zoom['reset']);
        $this->assertTrue($zoom['closed'], 'The close button leaves the dialog open.');
        $this->assertSame(1, $zoom['copies']);
    }
}
