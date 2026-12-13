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

// assets/js/read-aloud.js over the markup a page writes around a text to read: the voice of the browser stubbed, so what is checked is what the controller hands it and how its button follows
#[Group('browser')]
class ReadAloudBehaviourTest extends JsCase
{
    private const string MARKUP = '<div data-controller="ui-read-aloud" data-ui-read-aloud-listen-value="Écouter" data-ui-read-aloud-stop-value="Arrêter">
            <div data-ui-read-aloud-target="text"><p>text-1</p></div>
            <div data-ui-read-aloud-target="text"><p>text-2</p></div>
            <button type="button" aria-pressed="false" data-ui-read-aloud-target="button" data-action="ui-read-aloud#toggle" hidden>Écouter</button>
        </div>';

    // A browser that speaks shows the button, reads every text in order, and a press while speaking stops it and puts the button back
    public function testTheTextsAreReadThenStopped(): void
    {
        $read = $this->observe(
            self::MARKUP,
            ['ui-read-aloud' => 'read-aloud'],
            'const spoken = [];
             let speaking = false;
             window.speechSynthesis.speak = (utterance) => { spoken.push(utterance.text); speaking = true; };
             window.speechSynthesis.cancel = () => { speaking = false; };
             Object.defineProperty(window.speechSynthesis, "speaking", { get: () => speaking });
             const button = root.querySelector("button");
             const shown = !button.hidden;
             button.click();
             const reading = { pressed: button.getAttribute("aria-pressed"), label: button.textContent };
             button.click();

             return { shown, spoken, reading, pressed: button.getAttribute("aria-pressed"), label: button.textContent };'
        );

        $this->assertTrue($read['shown'], 'The button stays hidden in a browser that speaks.');
        $this->assertSame(["text-1\n\ntext-2"], array_map(static fn (string $text): string => preg_replace('/\n+/', "\n\n", $text), $read['spoken']));
        $this->assertSame(['pressed' => 'true', 'label' => 'Arrêter'], $read['reading']);
        $this->assertSame('false', $read['pressed'], 'A second press leaves the button pressed.');
        $this->assertSame('Écouter', $read['label']);
    }

    // A text marked with another language than the page's, around the controller or on the text itself, is read in its own
    public function testATextIsReadInItsOwnLanguage(): void
    {
        $langs = $this->observe(
            self::MARKUP . '<div lang="en">' . self::MARKUP . '</div>' . str_replace('target="text">', 'target="text" lang="es">', self::MARKUP),
            ['ui-read-aloud' => 'read-aloud'],
            'document.documentElement.lang = "fr";
             const spoken = [];
             window.speechSynthesis.speak = (utterance) => spoken.push(utterance.lang);
             window.speechSynthesis.cancel = () => {};
             root.querySelectorAll("button").forEach((button) => button.click());

             return spoken;'
        );

        $this->assertSame(['fr', 'en', 'es'], $langs);
    }
}
