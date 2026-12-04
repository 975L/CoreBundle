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

// assets/js/suggest.js, with the url it reads answered by a stubbed fetch
#[Group('browser')]
class SuggestBehaviourTest extends JsCase
{
    private const string FIXTURE = '<form data-controller="ui-suggest" data-ui-suggest-url-value="/suggestion">
        <input type="text" name="pseudo" value="typed" data-ui-suggest-key="pseudo">
        <input type="password" name="first" data-ui-suggest-key="password">
        <input type="password" name="second" data-ui-suggest-key="password">
        <button type="button" data-action="ui-suggest#fill" data-ui-suggest-key-param="pseudo">pseudo</button>
        <button type="button" data-action="ui-suggest#fill" data-ui-suggest-key-param="password">password</button>
    </form>';

    // Checks a button fills the fields of its key alone, a password written in both fields and shown
    public function testTheButtonFillsTheFieldsOfItsKeyAndShowsAPassword(): void
    {
        $fields = $this->suggest('window.fetch = async () => ({ ok: true, json: async () => ({ pseudo: "otter-calm-12", password: "OtterCalm12" }) });', 'password');

        $this->assertSame(['typed', 'OtterCalm12', 'OtterCalm12'], $fields['values'], 'The password was not written in both of its fields, or reached the pseudo.');
        $this->assertSame(['text', 'text', 'text'], $fields['types'], 'The password filled is still hidden from the one who chose it.');
    }

    // Checks the fields are left as they were when the url does not answer
    public function testAFailedSuggestionLeavesTheFieldsAsTheyWere(): void
    {
        $fields = $this->suggest('window.fetch = async () => { throw new Error("offline"); };', 'pseudo');

        $this->assertSame(['typed', '', ''], $fields['values'], 'A failed suggestion changed what was typed.');
    }

    // Clicks the button of a key, the fetch stubbed beforehand, and reads the fields back
    private function suggest(string $fetch, string $key): mixed
    {
        return $this->observe(
            self::FIXTURE,
            ['ui-suggest' => 'suggest'],
            sprintf('root.querySelector(\'[data-ui-suggest-key-param="%s"]\').click();
                await new Promise((r) => setTimeout(r, 50));
                const fields = [...root.querySelectorAll("input")];
                window.fetch = window.__realFetch;

                return { values: fields.map((field) => field.value), types: fields.map((field) => field.type) };', $key),
            // The page is shared by the whole run: its own fetch is put back by the probe
            ['before' => 'window.__realFetch ??= window.fetch; ' . $fetch]
        );
    }
}
