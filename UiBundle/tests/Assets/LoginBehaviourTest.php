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

// assets/js/passkey.js and login-door.js in a real browser, its authenticator and the server answered by the scenario
#[Group('browser')]
class LoginBehaviourTest extends JsCase
{
    private const string BUTTON = '<form><input type="hidden" data-passkey-capable></form>
        <div hidden data-controller="ui-passkey" data-ui-passkey-options-url-value="/options" data-ui-passkey-url-value="/send" data-ui-passkey-token-value="token"
            data-ui-passkey-adding-value="%s" data-ui-passkey-error-label-value="failed" data-ui-passkey-known-label-value="known" data-ui-passkey-unknown-label-value="unknown">
            <button type="button" data-action="ui-passkey#run" data-ui-passkey-target="button">Go</button><p data-ui-passkey-target="status"></p>
        </div>';

    // The device's lock, then the server: options first, whatever was sent kept, the second call refused so the page stays
    private const string DEVICE = 'const bytes = (...values) => new Uint8Array(values).buffer;
        window.__capable = %s;
        window.PublicKeyCredential.isUserVerifyingPlatformAuthenticatorAvailable = async () => window.__capable;
        window.__asked = null;
        window.__device = async () => ({ id: "-_8", rawId: bytes(251, 255), type: "public-key", response: {
            clientDataJSON: bytes(1), attestationObject: bytes(2), authenticatorData: bytes(3), signature: bytes(4), userHandle: bytes(5), getTransports: () => ["internal"],
        } });
        const ask = (options) => { window.__asked = options.publicKey; return window.__device(); };
        Object.defineProperty(navigator, "credentials", { configurable: true, value: { create: ask, get: ask } });
        window.__posts = [];
        window.fetch = async (url, options) => {
            window.__posts.push({ url: String(url), token: options.headers["X-CSRF-Token"], body: options.body ? JSON.parse(options.body) : null });
            return "/options" === String(url)
                ? { ok: true, json: async () => ({ challenge: "-_8", user: { id: "AQI", name: "a" }, excludeCredentials: [{ type: "public-key", id: "AQI" }] }) }
                : { ok: false, json: async () => ({ error: "refused here" }) };
        };';

    private const string TICK = 'const tick = () => new Promise((r) => setTimeout(r, 50)); ';

    private const string STATE = 'const box = root.querySelector("[data-controller]");
        const state = { hidden: box.hidden, capable: root.querySelector("[data-passkey-capable]").value, posts: window.__posts, said: box.querySelector("p").textContent, disabled: box.querySelector("button").disabled };';

    // Without a lock of its own, the device is offered nothing and the password form is told nothing
    public function testADeviceUnableToSeesNoButton(): void
    {
        $state = $this->passkey('await tick(); ' . self::STATE . ' return state;', capable: false);

        $this->assertTrue($state['hidden']);
        $this->assertSame('', $state['capable']);
    }

    // The bytes come and go in base64url, the token with each call, and a refusal is said in the server's words, the button back
    public function testSigningInSendsTheDevicesAnswer(): void
    {
        $state = $this->passkey('await tick(); const before = root.querySelector("[data-passkey-capable]").value; root.querySelector("button").click(); await tick(); await tick(); ' . self::STATE . ' return { ...state, before, challenge: Array.from(window.__asked.challenge) };');

        $this->assertFalse($state['hidden']);
        $this->assertSame('1', $state['before']);
        $this->assertSame('missed', $state['capable']);
        $this->assertSame([251, 255], $state['challenge']);
        $this->assertSame(['/options', '/send'], array_column($state['posts'], 'url'));
        $this->assertSame(['token', 'token'], array_column($state['posts'], 'token'));
        $this->assertSame('-_8', $state['posts'][1]['body']['rawId']);
        $this->assertSame(['clientDataJSON' => 'AQ', 'authenticatorData' => 'Aw', 'signature' => 'BA', 'userHandle' => 'BQ'], $state['posts'][1]['body']['response']);
        $this->assertSame('refused here', $state['said']);
        $this->assertFalse($state['disabled']);
    }

    // Adding a device sends what it made, and says so when it was added already; its window closed is no error
    public function testAddingADevice(): void
    {
        $state = $this->passkey('await tick(); const button = root.querySelector("button"); button.click(); await tick(); await tick(); ' . self::STATE . '
            const excluded = Array.from(window.__asked.excludeCredentials[0].id);
            const fail = async (name) => { window.__device = async () => { throw new DOMException("", name); }; button.click(); await tick(); await tick(); return box.querySelector("p").textContent; };
            return { ...state, excluded, known: await fail("InvalidStateError"), closed: await fail("NotAllowedError"), broken: await fail("UnknownError") };', adding: true);

        $this->assertSame('1', $state['capable']);
        $this->assertSame([1, 2], $state['excluded']);
        $this->assertSame(['clientDataJSON' => 'AQ', 'attestationObject' => 'Ag', 'transports' => ['internal']], $state['posts'][1]['body']['response']);
        $this->assertSame('known', $state['known']);
        $this->assertSame('', $state['closed']);
        $this->assertSame('failed', $state['broken']);
    }

    // A device never added answers as a closed window does: signing in says where to add it rather than nothing, the button back
    public function testSigningInOnADeviceNeverAddedSaysSo(): void
    {
        $state = $this->passkey('await tick(); window.__device = async () => { throw new DOMException("", "NotAllowedError"); }; root.querySelector("button").click(); await tick(); await tick(); ' . self::STATE . ' return state;');

        $this->assertSame('unknown', $state['said']);
        $this->assertSame('missed', $state['capable']);
        $this->assertFalse($state['disabled']);
    }

    // The side picked is kept for the next visit
    public function testTheSidePickedIsKept(): void
    {
        $cookie = $this->observe(
            '<div data-controller="ui-login-door"><fieldset data-action="change->ui-login-door#keep"><input type="radio" name="login_door" value="child"><input type="radio" name="login_door" value="member"></fieldset></div>',
            ['ui-login-door' => 'login-door'],
            'root.querySelector("[value=member]").click(); return document.cookie;'
        );

        $this->assertStringContainsString('c975l_login_door=member', $cookie);
    }

    // Nothing shows before a side is picked, then its form alone; a site without children shows its one form at once
    public function testTheStylesheetShowsTheSidePicked(): void
    {
        $tile = '<label class="login-choice__tile login-choice__tile--%1$s"><input type="radio" name="login_door" value="%1$s"></label>';
        $page = '<div class="login"><fieldset class="login-choice">' . sprintf($tile, 'child') . sprintf($tile, 'member') . '</fieldset><div class="login-panel login-panel--child">child</div><div class="login-panel login-panel--member">member</div></div>';
        $shown = 'const shown = () => [...root.querySelectorAll(".login-panel")].filter((panel) => "none" !== getComputedStyle(panel).display).map((panel) => panel.textContent);';
        $options = ['css' => $this->shipped('public/css/styles.css')];

        $states = $this->observe($page, [], $shown . 'const before = shown(); root.querySelector("[value=child]").click(); const child = shown(); root.querySelector("[value=member]").click(); return [before, child, shown()];', $options);
        $this->assertSame([[], ['child'], ['member']], $states);

        $this->assertSame(['member'], $this->observe('<div class="login"><div class="login-panel login-panel--member">member</div></div>', [], $shown . 'return shown();', $options));
    }

    private function passkey(string $probe, bool $capable = true, bool $adding = false): mixed
    {
        return $this->observe(sprintf(self::BUTTON, $adding ? 'true' : 'false'), ['ui-passkey' => 'passkey'], self::TICK . $probe, ['before' => sprintf(self::DEVICE, $capable ? 'true' : 'false')]);
    }
}
