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

// assets/js/file-drawer.js over the markup templates/blocks/FileDrawer.html.twig writes: the name typed sorted among the others at every key, and the hint following what it still misses
#[Group('browser')]
class FileDrawerBehaviourTest extends JsCase
{
    private const string MARKUP = '<section class="file-drawer" data-controller="ui-file-drawer" data-ui-file-drawer-date-value="2026-07-14" data-ui-file-drawer-extension-value="jpg" data-ui-file-drawer-hint-date-value="hint-date" data-ui-file-drawer-hint-characters-value="hint-characters" data-ui-file-drawer-hint-extension-value="hint-extension" data-ui-file-drawer-done-value="done">
            <input type="text" value="item 5.jpg" data-ui-file-drawer-target="input" data-action="ui-file-drawer#sort">
            <p data-ui-file-drawer-target="status"></p>
            <ul data-ui-file-drawer-target="list">
                <li class="file-drawer__file" data-ui-file-drawer-target="file">2026-01-15-item-1.odt</li>
                <li class="file-drawer__file is-mine" data-ui-file-drawer-target="file" data-mine>item 5.jpg</li>
                <li class="file-drawer__file" data-ui-file-drawer-target="file">2026-09-20-item-3.png</li>
            </ul>
        </section>';

    // Every name typed moves the file to its place by name and says the first rule it still breaks: the date first, then the extension, then the characters
    public function testTheFileJumpsToItsPlaceAndTheHintFollows(): void
    {
        $steps = $this->observe(
            self::MARKUP,
            ['ui-file-drawer' => 'file-drawer'],
            'const input = root.querySelector("input");
             const read = () => ({
                 files: [...root.querySelectorAll("li")].map((item) => item.textContent),
                 mine: root.querySelector("li.is-mine")?.textContent ?? null,
                 status: root.querySelector("p").textContent,
             });
             const steps = [read()];
             for (const name of ["2026-07-14 item 5.jpg", "2026-07-14-item-5.png", "2026-07-14-item-5.jpg"]) {
                 input.value = name;
                 input.dispatchEvent(new Event("input", { bubbles: true }));
                 steps.push(read());
             }

             return steps;'
        );

        $this->assertSame(['2026-01-15-item-1.odt', '2026-09-20-item-3.png', 'item 5.jpg'], $steps[0]['files']);
        $this->assertSame('hint-date', $steps[0]['status']);
        $this->assertSame(['2026-01-15-item-1.odt', '2026-07-14 item 5.jpg', '2026-09-20-item-3.png'], $steps[1]['files']);
        $this->assertSame('hint-characters', $steps[1]['status']);
        $this->assertSame('hint-extension', $steps[2]['status']);
        $this->assertSame('2026-07-14-item-5.jpg', $steps[3]['mine']);
        $this->assertSame('done', $steps[3]['status']);
    }

    // The drawer it laid out still holds the other files once Turbo takes the page away and puts it back, which reconnects the controller on that very markup
    public function testTheOtherFilesSurviveAReconnect(): void
    {
        $files = $this->observe(
            self::MARKUP,
            ['ui-file-drawer' => 'file-drawer'],
            'const section = root.querySelector("section");
             section.remove();
             await new Promise((r) => setTimeout(r, 20));
             root.appendChild(section);
             await new Promise((r) => setTimeout(r, 20));

             return [...root.querySelectorAll("li")].map((item) => item.textContent);'
        );

        $this->assertSame(['2026-01-15-item-1.odt', '2026-09-20-item-3.png', 'item 5.jpg'], $files, 'A reconnect lost the other files, read from items the controller built without their target.');
    }
}
