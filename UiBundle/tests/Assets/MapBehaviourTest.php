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

// assets/js/map.js drawing over the Leaflet this bundle vendors, served from the path a site serves it from, and driven under the identifier templates/components/Map/Map.html.twig actually writes
// LeafletContractTest proves the library still draws when driven correctly; this proves this controller drives it correctly, which is the other half. Between the two sits everything only a browser can answer: a canvas whose size is read as it is built, a map framed on its markers, and a Google map that must not appear before a visitor has been asked
#[Group('browser')]
class MapBehaviourTest extends JsCase
{
    private const string BANNER = '<div data-controller="cookie-consent"></div>';

    // What the layout renders for whoever may act on a missing map, outside every cached block
    private const string DIAGNOSTIC = '<div id="ui-map-diagnostic" hidden data-refused="La carte n\'a pas pu etre chargee." data-csp="La politique du site (%directive%) refuse les hotes de Google." data-no-key="Aucune cle pour cette carte."></div>';

    private const string CONSENT = 'window.CookieConsent = {
        granted: %s,
        acceptedCategory(category) { return "content" === category && this.granted; },
        acceptCategory(category) { this.granted = "content" === category; window.dispatchEvent(new CustomEvent("cc:onChange")); },
    };';

    // What the map was framed on, and where each marker sits, are the map's own to answer - no class on an element says either. The library is caught as it is defined, once for the page, the controller keeping a single loader for the whole document
    private const string HOOK = 'window.__maps = []; window.__markers = [];
        if (!window.__hooked) {
            window.__hooked = true;
            let held = window.L;
            Object.defineProperty(window, "L", {
                configurable: true,
                get: () => held,
                set(value) {
                    held = value;
                    if (value && !value.__wrapped) {
                        value.__wrapped = true;
                        const map = value.map;
                        const marker = value.marker;
                        value.map = (...args) => { const made = map(...args); window.__maps.push(made); return made; };
                        value.marker = (...args) => { const made = marker(...args); window.__markers.push(made); return made; };
                    }
                },
            });
        }';

    // Two places far enough apart that framing on them has to leave both ends
    private const string POINTS = '[{"label":"Annecy","latitude":45.8992,"longitude":6.1294,"text":"Le lac","url":"/annecy"},{"label":"Chamonix <script>","latitude":45.9237,"longitude":6.8694}]';

    // The drawn map is waited for rather than timed: under load, the library loads after a fixed settle
    private const string DRAWN = 'for (let i = 0; i < 80 && root.querySelectorAll(".ui-map__pin").length < 2; i++) { await new Promise((r) => setTimeout(r, 50)); } ';

    // Which library drew the map
    private const string ENGINE = 'return { maplibre: root.querySelector(".maplibregl-canvas") !== null, leaflet: root.querySelector(".leaflet-container") !== null };';

    // OpenStreetMap writes no cookie, so nothing is ever held back for it
    public function testAMapOverOpenStreetMapIsDrawnWithoutAskingAnything(): void
    {
        $drawn = $this->map(
            // The drawn map is waited for rather than timed: under load, the library loads after a fixed settle
            'for (let i = 0; i < 60 && root.querySelectorAll(".ui-map__pin").length < 2; i++) {
                 await new Promise((r) => setTimeout(r, 50));
             }
             return {
                 hidden: root.querySelector("[data-ui-map-target=canvas]").hidden,
                 container: root.querySelector(".leaflet-container") !== null,
                 pins: root.querySelectorAll(".ui-map__pin").length,
                 tiles: root.querySelectorAll(".leaflet-tile").length,
                 list: root.querySelectorAll("[data-ui-map-target=list] li").length,
             };'
        );

        $this->assertFalse($drawn['hidden'], 'The canvas is still hidden, so the map was never revealed.');
        $this->assertTrue($drawn['container'], 'Leaflet was never given the canvas.');
        $this->assertSame(2, $drawn['pins'], 'The places are not on the map, or not with this bundle\'s own pin.');
        $this->assertGreaterThan(0, $drawn['tiles'], 'The tile layer laid nothing out.');
        $this->assertSame(2, $drawn['list'], 'The server-rendered list of places is gone, which is the only version of the block a screen reader and a keyboard can work through.');
    }

    // Both providers read the container's size as they build, and a display:none box is 0x0 - the map then paints a grey grid that only puts itself right on the next window resize
    public function testTheCanvasIsRevealedBeforeTheLibraryIsHandedIt(): void
    {
        $this->assertGreaterThan(
            0,
            $this->map('return root.querySelector(".leaflet-container").getBoundingClientRect().height;'),
            'The map was built against a box of no size, which paints a grey grid until the window is resized.'
        );
    }

    // Several places: the map frames itself on them rather than staying on the first
    public function testAMapOfSeveralPlacesFramesItselfOnAllOfThem(): void
    {
        $centre = $this->map('return window.__maps[0].getCenter().lng;');

        $this->assertGreaterThan(6.1294, $centre, 'The map stayed on the first place instead of framing the pair.');
        $this->assertLessThan(6.8694, $centre, 'The map framed itself past the last place.');
    }

    // A single place keeps the zoom the editor chose: framing on one marker's bounds zooms as far in as the map goes, on a street corner nobody can place
    public function testASinglePlaceKeepsTheZoomTheEditorChose(): void
    {
        $this->assertSame(
            11,
            $this->map('return window.__maps[0].getZoom();', ['points' => '[{"label":"Annecy","latitude":45.8992,"longitude":6.1294}]']),
            'A map of one place did not keep the zoom it was given, so it framed itself onto a single point.'
        );
    }

    // The label and the text are what an editor typed, and the address a marker sits at is no reason for them to reach a popup unescaped
    public function testWhatAnEditorTypedReachesThePopupAsText(): void
    {
        $popup = $this->map(
            'window.__markers[1].openPopup();
             await new Promise((r) => setTimeout(r, 60));

             return { text: document.querySelector(".ui-map__popup strong")?.textContent ?? null, scripts: document.querySelectorAll(".ui-map__popup script").length };'
        );

        $this->assertSame('Chamonix <script>', $popup['text'], 'The label does not reach the popup as the editor typed it.');
        $this->assertSame(0, $popup['scripts'], 'A label was interpreted as markup on its way into the popup.');
    }

    // A place carrying an address is a link, one without is not - and neither is ever built from a string
    public function testAPlaceWithAnAddressIsALinkAndOneWithoutIsNot(): void
    {
        $shapes = $this->map(
            'window.__markers[0].openPopup();
             await new Promise((r) => setTimeout(r, 60));
             const linked = document.querySelector(".ui-map__popup a")?.getAttribute("href") ?? null;
             const text = document.querySelector(".ui-map__popup p")?.textContent ?? null;

             return { linked, text };'
        );

        $this->assertSame('/annecy', $shapes['linked'], 'A place with an address is not a link in its popup.');
        $this->assertSame('Le lac', $shapes['text'], 'The text an editor wrote for a place never reaches its popup.');
    }

    // A listing whose places are of several sorts is read by telling them apart: the one naming an image is drawn with it, and the one naming none keeps the pin the stylesheet draws
    public function testAPlaceNamingItsOwnImageIsDrawnWithItAndTheOthersKeepThePin(): void
    {
        $drawn = $this->map(
            'return {
                 images: [...root.querySelectorAll(".leaflet-marker-icon img, img.leaflet-marker-icon")].map((i) => i.getAttribute("src")),
                 pins: root.querySelectorAll(".ui-map__pin").length,
             };',
            ['points' => '[{"label":"Morette","latitude":45.8992,"longitude":6.1294,"icon":"/images/monument.svg"},{"label":"Glières","latitude":45.9237,"longitude":6.8694}]']
        );

        $this->assertSame(['/images/monument.svg'], $drawn['images'], 'The place naming its own image was not drawn with it.');
        $this->assertSame(1, $drawn['pins'], 'The place naming no image did not keep the bundle\'s own pin.');
    }

    // The failure this whole arrangement is built around: a Google map must not appear before the visitor has been asked
    public function testAGoogleMapIsNeverDrawnBeforeConsentIsGiven(): void
    {
        $state = $this->map(
            'return {
                 drawn: !!root.querySelector(".leaflet-container") || window.__maps.length > 0,
                 prompt: !root.querySelector("[data-ui-map-target=consent]").hidden,
                 canvas: root.querySelector("[data-ui-map-target=canvas]").hidden,
                 asked: [...document.querySelectorAll("script[src]")].filter((s) => s.src.includes("googleapis")).length,
                 list: root.querySelectorAll("[data-ui-map-target=list] li").length,
             };',
            ['provider' => 'google', 'needsConsent' => 'true', 'banner' => true, 'consent' => 'false']
        );

        $this->assertFalse($state['drawn'], 'A Google map was drawn with consent still pending.');
        $this->assertSame(0, $state['asked'], 'Google\'s script was fetched before the visitor was asked, which is the request that hands it their address.');
        $this->assertTrue($state['prompt'], 'Nothing on screen asks the visitor for the consent the map is waiting on.');
        $this->assertTrue($state['canvas'], 'The empty canvas is on screen over the list of places.');
        $this->assertSame(2, $state['list'], 'The places are not readable at all while consent is pending.');
    }

    // A provider writing no cookie of its own must never be held back, banner or no banner
    public function testAMapNeedingNoConsentIsDrawnEvenOnAPageThatHasABanner(): void
    {
        $this->assertTrue(
            (bool) $this->map(
                'return !!root.querySelector(".leaflet-container");',
                ['banner' => true, 'consent' => 'false']
            ),
            'A map over a provider that writes no cookie was held back behind a banner it has no business waiting for.'
        );
    }

    // A page with no banner still asks before Google is reached, and the accord given in place draws the map and is kept for the visit
    public function testAPageWithNoBannerAsksInPlaceAndKeepsTheAccord(): void
    {
        $state = $this->map(
            'const before = { drawn: !!root.querySelector(".leaflet-container"), prompt: !root.querySelector("[data-ui-map-target=consent]").hidden };
             root.querySelector("[data-action=\'ui-map#accept\']").click();
             await new Promise((r) => setTimeout(r, 300));
             const after = { drawn: !!root.querySelector(".leaflet-container"), prompt: !root.querySelector("[data-ui-map-target=consent]").hidden, kept: sessionStorage.getItem("c975l-consent-content") };
             sessionStorage.removeItem("c975l-consent-content");

             return { before, after };',
            ['needsConsent' => 'true', 'head' => 'sessionStorage.removeItem("c975l-consent-content");']
        );

        $this->assertSame(['drawn' => false, 'prompt' => true], $state['before'], 'A map needing consent was drawn on a page with no banner, before anything was asked.');
        $this->assertSame(['drawn' => true, 'prompt' => false, 'kept' => '1'], $state['after'], 'The accord given in place did not draw the map, or was not kept for the visit.');
    }

    // "cc:onConsent" fires on every load once the choice is known, so a returning visitor gets the map without clicking again
    public function testConsentGivenAfterwardsDrawsTheMapAndTakesThePromptAway(): void
    {
        $state = $this->map(
            // The drawn map is waited for rather than timed: under load, the library loads after a fixed settle
            'window.CookieConsent.granted = true;
             window.dispatchEvent(new CustomEvent("cc:onConsent"));
             for (let i = 0; i < 60 && !root.querySelector(".leaflet-container"); i++) {
                 await new Promise((r) => setTimeout(r, 50));
             }

             return { drawn: !!root.querySelector(".leaflet-container"), prompt: !root.querySelector("[data-ui-map-target=consent]").hidden };',
            ['needsConsent' => 'true', 'banner' => true, 'consent' => 'false']
        );

        $this->assertTrue($state['drawn'], 'Consent was given and no map was drawn, so a returning visitor is asked again for nothing.');
        $this->assertFalse($state['prompt'], 'The prompt still asks for an answer that has been given.');
    }

    // A tile server refusing the request, a key Google turned down, a stylesheet that never arrived: the list of places is what stays
    public function testALibraryThatCannotBeLoadedLeavesTheListOnScreen(): void
    {
        $state = $this->map(
            // The failed load is waited for rather than timed: under load, restore runs after a fixed settle
            'for (let i = 0; i < 60 && !root.querySelector("[data-ui-map-target=canvas]").hidden; i++) {
                 await new Promise((r) => setTimeout(r, 50));
             }
             return { canvas: root.querySelector("[data-ui-map-target=canvas]").hidden, list: root.querySelectorAll("[data-ui-map-target=list] li").length };',
            // Its own copy of the controller: the loader is kept for the life of the document, so a map drawn by an earlier scenario would hand this one a library already in place
            ['script' => 'http://127.0.0.1:1/leaflet.js', 'fresh' => true]
        );

        $this->assertTrue($state['canvas'], 'A map that could not be drawn left an empty box on screen.');
        $this->assertSame(2, $state['list'], 'A failure to draw took the places away with it.');
    }

    // The room a map takes is taken before its library is asked for: revealed at the end of the load, the canvas and the list it replaces reflowed the page twice
    public function testTheRoomTheMapWillTakeIsTakenBeforeItIsDrawn(): void
    {
        $reserved = $this->map(
            'return {
                 drawn: root.querySelector(".leaflet-container") !== null,
                 canvas: root.querySelector("[data-ui-map-target=canvas]").hidden,
                 picker: root.querySelector("[data-ui-map-target=select]").hidden,
                 list: root.querySelector("[data-ui-map-target=list]").hidden,
             }',
            // Below the fold, so the block is scheduled but not drawn: what the page looks like in the window between the two
            ['select' => true, 'below' => true]
        );

        $this->assertFalse($reserved['drawn'], 'The scenario drew the map it has to catch the page before.');
        $this->assertFalse($reserved['canvas'], 'The canvas was still out of the flow, so the map grows the page when it draws.');
        $this->assertFalse($reserved['picker'], 'The picker was still hidden, so it takes the list\'s place only once the map is drawn.');
        $this->assertTrue($reserved['list'], 'The written-out list was still on screen, and the page loses its whole length when the map draws.');
    }

    // The picker points at markers, so a map that drew none takes it away again (see restore), the written-out list being all there is left to read
    public function testAMapThatCouldNotBeDrawnKeepsTheListRatherThanThePicker(): void
    {
        $state = $this->map(
            // The failed load is waited for rather than timed: under load, restore runs after a fixed settle
            'for (let i = 0; i < 60 && !root.querySelector("[data-ui-map-target=select]").hidden; i++) {
                 await new Promise((r) => setTimeout(r, 50));
             }
             return { picker: root.querySelector("[data-ui-map-target=select]").hidden, list: root.querySelector("[data-ui-map-target=list]").hidden };',
            ['script' => 'http://127.0.0.1:1/leaflet.js', 'fresh' => true, 'select' => true]
        );

        $this->assertTrue($state['picker'], 'A picker was offered for markers that were never drawn.');
        $this->assertFalse($state['list'], 'The list was hidden behind a picker that can find nothing.');
    }

    // A block holding no place draws nothing at all rather than a map centred on nowhere
    public function testABlockWithNoPlaceDrawsNothing(): void
    {
        $this->assertFalse(
            (bool) $this->map('return !!root.querySelector(".leaflet-container");', ['points' => '[]']),
            'A block holding no place still built a map, centred on a point that does not exist.'
        );
    }

    // Turbo caches the page as it stands, and a drawn map holds listeners on the window it would otherwise keep
    public function testDisconnectingTakesTheDrawnMapDown(): void
    {
        $this->assertTrue(
            (bool) $this->map(
                'const block = root.querySelector("[data-controller~=ui-map]");
                 document.createElement("div").appendChild(block);
                 await new Promise((r) => setTimeout(r, 100));

                 return !block.querySelector(".leaflet-container .leaflet-pane");'
            ),
            'The drawn map outlived the block it belongs to, so a cached page comes back holding a map nothing owns.'
        );
    }

    // A health check is read by somebody who went looking; the person who has just placed the block is looking at the page. Said in place, and only to whoever may act on it
    public function testAMapThatCouldNotBeLoadedSaysWhyToWhoeverMayActOnIt(): void
    {
        $said = $this->map(
            // The failed load is waited for rather than timed: under load, the diagnostic is written after a fixed settle
            'for (let i = 0; i < 60 && root.querySelector("[data-ui-map-target=diagnostic]").hidden; i++) {
                 await new Promise((r) => setTimeout(r, 50));
             }
             return { text: root.querySelector("[data-ui-map-target=diagnostic]").textContent, hidden: root.querySelector("[data-ui-map-target=diagnostic]").hidden };',
            ['script' => 'http://127.0.0.1:1/leaflet.js', 'fresh' => true, 'diagnostic' => true]
        );

        $this->assertSame('La carte n\'a pas pu etre chargee.', $said['text'], 'A map that could not be loaded says nothing where it should have been drawn.');
        $this->assertFalse($said['hidden'], 'The reason was written where nobody can read it.');
    }

    // A visitor is shown the list of places and told nothing about a key or a policy that is not theirs to change - the page carries no sentence to tell it with
    public function testAVisitorIsToldNothingAtAll(): void
    {
        $this->assertSame(
            ['text' => '', 'hidden' => true],
            $this->map(
                'const element = root.querySelector(".ui-map__diagnostic"); return { text: element.textContent, hidden: element.hidden };',
                ['script' => 'http://127.0.0.1:1/leaflet.js', 'fresh' => true]
            ),
            'A visitor is shown why a map is missing, on a site whose content is the list of places under it.'
        );
    }

    // A provider missing its key draws nothing, and whoever may add it is told so in place - the controller then loads nothing
    public function testAMapWithNoKeySaysSoToWhoeverMayActOnIt(): void
    {
        $said = $this->map(
            'const element = root.querySelector(".ui-map__diagnostic"); return { text: element.textContent, hidden: element.hidden, canvas: root.querySelector(".ui-map__canvas").hidden };',
            ['diagnostic' => true, 'usable' => 'false']
        );

        $this->assertSame(['text' => 'Aucune cle pour cette carte.', 'hidden' => false, 'canvas' => true], $said);
    }

    // A policy refusing Google's host blocks the fetch and leaves nothing a script can read afterwards: this event is the only account of it, and naming the directive is what makes the sentence actionable
    public function testAMapRefusedByThePolicyNamesTheDirectiveThatRefusedIt(): void
    {
        $said = $this->map(
            'document.dispatchEvent(new SecurityPolicyViolationEvent("securitypolicyviolation", {
                 bubbles: true,
                 documentURI: window.location.href,
                 referrer: "",
                 blockedURI: "https://maps.googleapis.com/maps/api/js",
                 violatedDirective: "script-src-elem",
                 effectiveDirective: "script-src-elem",
                 originalPolicy: "script-src \'self\'",
                 disposition: "enforce",
                 sourceFile: "",
                 sample: "",
                 statusCode: 200,
                 lineNumber: 0,
                 columnNumber: 0,
             }));
             window.scrollTo(0, 3000);
             await new Promise((r) => setTimeout(r, 1200));

             try {
                 return root.querySelector("[data-ui-map-target=diagnostic]").textContent;
             } finally {
                 document.head.append = window.__headAppend;
             }',
            [
                'provider' => 'google',
                'fresh' => true,
                'diagnostic' => true,
                'below' => true,
                // Google's script refused as the policy would, without ever reaching the network
                'head' => 'window.__headAppend = document.head.append;
                    document.head.append = function (...nodes) { nodes.forEach((node) => "SCRIPT" === node.tagName && setTimeout(() => node.onerror?.())); };',
            ]
        );

        $this->assertSame(
            'La politique du site (script-src-elem) refuse les hotes de Google.',
            $said,
            'A map the site\'s own policy refused is reported as a provider that did not answer, which sends whoever reads it looking at the wrong thing.'
        );
    }

    // A font, another embed, anything else the policy refuses on the same page is not this block's to report
    public function testAViolationRaisedBySomethingElseIsNotAttributedToTheMap(): void
    {
        $said = $this->map(
            'document.dispatchEvent(new SecurityPolicyViolationEvent("securitypolicyviolation", {
                 bubbles: true,
                 documentURI: window.location.href,
                 referrer: "",
                 blockedURI: "https://fonts.googleapis.com/css2",
                 violatedDirective: "style-src-elem",
                 effectiveDirective: "style-src-elem",
                 originalPolicy: "style-src \'self\'",
                 disposition: "enforce",
                 sourceFile: "",
                 sample: "",
                 statusCode: 200,
                 lineNumber: 0,
                 columnNumber: 0,
             }));
             window.scrollTo(0, 3000);
             await new Promise((r) => setTimeout(r, 1200));

             return root.querySelector("[data-ui-map-target=diagnostic]").textContent;',
            ['script' => 'http://127.0.0.1:1/leaflet.js', 'fresh' => true, 'diagnostic' => true, 'below' => true]
        );

        $this->assertSame('La carte n\'a pas pu etre chargee.', $said, 'A stylesheet somebody else\'s policy refused was reported as the reason this map is missing.');
    }

    // Google copies a nonce it finds on the page onto the <style> and <script> elements its API injects afterwards (see its Content-Security-Policy guide), which is the whole reason a site can keep "style-src: \'self\'" with a nonce and still draw a Google map - the alternative being to open every page of that site to inline styles for the sake of one block
    // Nothing here reaches Google: the loader element is caught as it is appended, before the browser has been given anything to fetch
    public function testTheGoogleLoaderCarriesThePagesNonceAndAStyleToReadItFrom(): void
    {
        $appended = $this->loader('jeton-de-la-page');

        $this->assertCount(2, $appended, 'The loader was appended alone, so Google has no style element to read a nonce from and its own are dropped by a nonced policy.');
        $this->assertSame('STYLE', $appended[0]['tag'], 'The style carrier does not come first, and Google reads the nonce of the first element of each kind it finds.');
        $this->assertSame('jeton-de-la-page', $appended[0]['nonce'], 'The style carrier does not carry the page\'s own nonce.');
        $this->assertSame('SCRIPT', $appended[1]['tag']);
        $this->assertSame('jeton-de-la-page', $appended[1]['nonce'], 'The loader itself carries no nonce, so a nonced script-src refuses it outright.');
        $this->assertStringStartsWith('https://maps.googleapis.com/', (string) $appended[1]['src']);
    }

    // A site serving no policy at all has no nonce to give, and an empty one written onto an element is worse than none
    public function testAPageServingNoPolicyAppendsNothingButTheLoader(): void
    {
        $appended = $this->loader(null);

        $this->assertCount(1, $appended, 'A page with no policy was given a style element it has no use for.');
        $this->assertSame('SCRIPT', $appended[0]['tag']);
        $this->assertSame('', $appended[0]['nonce'], 'An empty nonce was written onto the loader.');
    }

    // A listing of dozens of places is a page of its own, so the block may hand them to the browser's own picker instead - which only holds where JavaScript runs, the written-out list being what everybody else reads
    public function testThePickerTakesTheListOverWhereverItIsOffered(): void
    {
        $swapped = $this->map(
            'return {
                 picker: root.querySelector("[data-ui-map-target=select]").hidden,
                 list: root.querySelector("[data-ui-map-target=list]").hidden,
             }',
            ['select' => true]
        );

        $this->assertFalse($swapped['picker'], 'The picker was left hidden.');
        $this->assertTrue($swapped['list'], 'The list was left on screen under the picker.');
    }

    // What the picker is for: a marker among dozens, found on the map itself - the page is never left, and the popup it opens carries the link to the place's own page
    public function testPickingAPlaceBringsTheMapOntoItsMarker(): void
    {
        $found = $this->map(
            'const where = window.location.href;
             const picker = root.querySelector("[data-ui-map-target=select]");
             picker.value = "1";
             picker.dispatchEvent(new Event("change", { bubbles: true }));
             await new Promise((r) => setTimeout(r, 100));

             const centre = window.__maps[0].getCenter();

             return {
                 latitude: Math.round(centre.lat * 1000) / 1000,
                 popup: root.querySelector(".leaflet-popup-content .ui-map__popup")?.textContent ?? null,
                 here: window.location.href === where,
             }',
            ['select' => true]
        );

        // The second of the two points the scenario maps, which the view was framed on both of before
        $this->assertSame(45.924, $found['latitude'], 'The map was not brought onto the picked marker.');
        $this->assertStringContainsString('Chamonix', (string) $found['popup'], 'The marker was not named by a popup of its own.');
        $this->assertTrue($found['here'], 'Picking a place took the visitor off the page.');
    }

    // The picker is on screen before the library has arrived (see reserve): a place picked in that window is found once the map draws, rather than lost
    public function testAPlacePickedBeforeTheMapIsDrawnIsFoundOnceItIs(): void
    {
        $found = $this->map(
            'const picker = root.querySelector("[data-ui-map-target=select]");
             picker.value = "1";
             picker.dispatchEvent(new Event("change", { bubbles: true }));
             const early = root.querySelector(".leaflet-container") === null;

             window.scrollTo(0, 3000);
             await new Promise((r) => setTimeout(r, 1200));
             window.scrollTo(0, 0);

             return {
                 early: early,
                 popup: root.querySelector(".leaflet-popup-content .ui-map__popup")?.textContent ?? null,
             }',
            ['select' => true, 'below' => true]
        );

        $this->assertTrue($found['early'], 'The scenario picked its place after the map was drawn, which is not the window it has to catch.');
        $this->assertStringContainsString('Chamonix', (string) $found['popup'], 'A place picked before the map was drawn was lost once it was.');
    }

    // The picker's first option names no place: it is the way back out of the view a picked place zoomed in, which nothing else on the map offers
    public function testPickingTheFirstOptionTakesTheMapBackOntoEveryPlace(): void
    {
        $back = $this->map(
            'const map = window.__maps[0];
             const read = () => ({ zoom: map.getZoom(), latitude: Math.round(map.getCenter().lat * 1000) / 1000 });
             const pick = async (value) => {
                 const picker = root.querySelector("[data-ui-map-target=select]");
                 picker.value = value;
                 picker.dispatchEvent(new Event("change", { bubbles: true }));
                 await new Promise((r) => setTimeout(r, 600));
             };

             await new Promise((r) => setTimeout(r, 600));
             const framed = read();
             await pick("1");
             const picked = read();
             await pick("");

             return { framed: framed, picked: picked, back: read(), popup: root.querySelector(".leaflet-popup") === null }',
            ['select' => true]
        );

        // The two points the scenario maps, framed on both of them at once, then the second of them alone at the block's own zoom
        $this->assertSame(['zoom' => 9, 'latitude' => 45.911], $back['framed'], 'The map did not open framed on both places.');
        $this->assertSame(['zoom' => 11, 'latitude' => 45.924], $back['picked'], 'The map was not brought onto the picked marker.');
        $this->assertSame($back['framed'], $back['back'], 'The map was not taken back onto both places.');
        $this->assertTrue($back['popup'], 'The place picked before left its popup open over the whole map.');
    }

    // The same map without that option, and any map whose library never arrived: nothing is taken away from anybody, the places staying written out
    public function testTheListIsLeftWholeWhereNoPickerIsOffered(): void
    {
        $kept = $this->map('return root.querySelector("[data-ui-map-target=list]").hidden');

        $this->assertFalse($kept, 'The list was hidden although no picker was rendered to replace it.');
    }

    // The engine is asserted on both sides: MapLibre silently replaced by Leaflet would pass every other test of this class
    public function testOpenFreeMapIsDrawnByMapLibreWithTheSitesOwnPins(): void
    {
        $drawn = $this->map(
            self::DRAWN . 'const pick = async (value) => { const select = root.querySelector("select"); select.value = value; select.dispatchEvent(new Event("change")); await new Promise((r) => setTimeout(r, 100)); };
             const popups = () => [...root.querySelectorAll(".maplibregl-popup .ui-map__popup")].map((popup) => popup.firstChild.textContent);
             const box = root.querySelector(".ui-map__canvas").getBoundingClientRect();
             const inside = [...root.querySelectorAll(".maplibregl-marker")].filter((marker) => {
                 const rect = marker.getBoundingClientRect();
                 return rect.left >= box.left && rect.right <= box.right;
             }).length;
             await pick("0");
             const first = popups();
             await pick("1");
             const second = popups();
             await pick("");
             return {
                 maplibre: root.querySelector(".maplibregl-canvas") !== null,
                 leaflet: root.querySelector(".leaflet-container") !== null,
                 pins: root.querySelectorAll(".maplibregl-marker > .ui-map__pin").length,
                 inside, first, second, back: popups(),
             };',
            ['provider' => 'openfreemap', 'select' => true]
        );

        $this->assertTrue($drawn['maplibre'], 'MapLibre never drew: the map fell back on Leaflet, or on the list of places.');
        $this->assertFalse($drawn['leaflet']);
        $this->assertSame(2, $drawn['pins'], 'The pin is the very element MapLibre moves, so its own transform is lost.');
        $this->assertSame(2, $drawn['inside'], 'The map was not framed on all its places.');
        $this->assertSame(['Annecy'], $drawn['first']);
        $this->assertSame(['Chamonix <script>'], $drawn['second'], 'The popup of the place before stays open, or the label is read as markup.');
        $this->assertSame([], $drawn['back'], 'Going back to every place leaves a popup open.');
    }

    // The style asks for English names: only the fields holding a place's name are rewritten, a road's number staying as it is
    public function testOpenFreeMapNamesPlacesInThePagesLanguage(): void
    {
        $fields = $this->map(sprintf(
            'const { localize } = await import("%s");
             const style = { version: 8, layers: [
                 { id: "ground", type: "background" },
                 { id: "place", type: "symbol", layout: { "text-size": 12, "text-field": ["case", ["has", "name:nonlatin"], ["concat", ["get", "name:latin"], "\n", ["get", "name:nonlatin"]], ["coalesce", ["get", "name_en"], ["get", "name"]]] } },
                 { id: "road", type: "symbol", layout: { "text-field": ["to-string", ["get", "ref"]] } },
             ] };
             return localize(style, "fr").layers.map((layer) => layer.layout ?? null);',
            $this->url('assets/js/map-openfreemap.js')
        ));

        $this->assertSame([
            null,
            ['text-size' => 12, 'text-field' => ['coalesce', ['get', 'name:fr'], ['get', 'name:latin'], ['get', 'name']]],
            ['text-field' => ['to-string', ['get', 'ref']]],
        ], $fields);
    }

    // Turbo changes the page's language without loading the library again: the names follow it at the next drawing
    public function testOpenFreeMapFollowsALanguageChangedWithoutAReload(): void
    {
        $languages = $this->map(sprintf(
            'const { default: driver } = await import("%s");
             const style = { version: 8, layers: [{ id: "place", type: "symbol", layout: { "text-field": ["get", "name_en"] } }] };
             const asked = [];
             const maplibre = { Map: class { constructor(options) { asked.push(options.style.layers[0].layout["text-field"][1][1]); throw new Error("drawn"); } } };
             const c = { pointsValue: [{ longitude: 6, latitude: 45 }], zoomValue: 11 };
             const before = document.documentElement.lang;
             for (const language of ["fr", "es-ES"]) {
                 document.documentElement.lang = language;
                 try { driver.draw(c, { maplibre, style }); } catch {}
             }
             document.documentElement.lang = before;
             return asked;',
            $this->url('assets/js/map-openfreemap.js')
        ));

        $this->assertSame(['name:fr', 'name:es'], $languages);
    }

    // OpenFreeMap out of reach, or refused by the site's policy: the places are still on a map
    public function testOpenFreeMapOutOfReachIsDrawnByLeaflet(): void
    {
        $this->assertSame(
            ['maplibre' => false, 'leaflet' => true],
            $this->map(self::DRAWN . self::ENGINE, ['provider' => 'openfreemap', 'fresh' => true, 'style' => 'http://127.0.0.1:1/style']),
        );
    }

    // A browser without WebGL is not sent the library either
    public function testABrowserWithoutWebGlIsDrawnByLeaflet(): void
    {
        $this->assertSame(
            ['maplibre' => false, 'leaflet' => true],
            $this->map(
                'try { ' . self::DRAWN . self::ENGINE . ' } finally { HTMLCanvasElement.prototype.getContext = window.__getContext; }',
                ['provider' => 'openfreemap', 'fresh' => true, 'head' => 'window.__getContext = HTMLCanvasElement.prototype.getContext; HTMLCanvasElement.prototype.getContext = () => null;'],
            ),
        );
    }

    /**
     * The Google loader caught as it is appended, the head standing in for itself so nothing is ever fetched.
     */
    private function loader(?string $nonce): mixed
    {
        return $this->map(
            'try {
                 await new Promise((r) => setTimeout(r, 50));

                 return window.__appended.map((element) => ({ tag: element.tagName, nonce: element.nonce, src: element.src ?? null }));
             } finally {
                 document.head.append = window.__headAppend;
                 document.querySelector("meta[name=csp-nonce]")?.remove();
             }',
            [
                'provider' => 'google',
                // Its own copy of the controller: the loader is kept for the life of the document, and a scenario finding one already there appends nothing
                'fresh' => true,
                'head' => sprintf(
                    '%s
                     window.__appended = [];
                     window.__headAppend = document.head.append;
                     document.head.append = function (...nodes) { window.__appended.push(...nodes); };',
                    null === $nonce
                        ? ''
                        : sprintf(
                            'const meta = document.createElement("meta");
                             meta.name = "csp-nonce";
                             meta.content = %s;
                             document.head.appendChild(meta);',
                            json_encode($nonce, \JSON_THROW_ON_ERROR)
                        )
                ),
            ]
        );
    }

    private function map(string $probe, array $options = []): mixed
    {
        // Defaults an option overrides, rather than one "??" per option: the complexity gate reads each of those as a branch, where this is a single set of values
        $options = array_replace([
            'points' => self::POINTS,
            'fresh' => false,
            'banner' => false,
            'below' => false,
            'provider' => 'leaflet',
            'script' => $this->url('public/js/leaflet.js'),
            'needsConsent' => 'false',
            // A style of one flat colour, carried by its own url: nothing is fetched from a tile server
            'style' => 'data:application/json,' . rawurlencode('{"version":8,"sources":{},"layers":[{"id":"ground","type":"background"}]}'),
            'diagnostic' => false,
            'consent' => 'false',
            'head' => '',
            'select' => false,
            'usable' => 'true',
        ], $options);

        $points = $options['points'];
        $banner = $options['banner'] ? self::BANNER : '';
        // A block below the fold is not drawn until it is scrolled to, which is the only window a scenario has to say something before the load is attempted
        $banner .= $options['below'] ? '<div class="ui-map__spacer"></div>' : '';
        // The sentences the layout hands the back-office alone (see components/Map/_diagnostic.html.twig)
        $banner .= $options['diagnostic'] ? self::DIAGNOSTIC : '';

        $items = '';
        foreach (json_decode($points, true, 512, \JSON_THROW_ON_ERROR) as $point) {
            $items .= sprintf('<li>%s</li>', htmlspecialchars((string) $point['label'], \ENT_QUOTES));
        }

        return $this->observe(
            sprintf(
                '%s<div class="ui-map" data-controller="ui-map"
                     data-ui-map-provider-value="%s"
                     data-ui-map-settings-value="%s"
                     data-ui-map-needs-consent-value="%s"
                     data-ui-map-zoom-value="11"
                     data-ui-map-usable-value="%s"
                     data-ui-map-points-value="%s">
                    <div data-ui-map-target="canvas" class="ui-map__canvas" hidden></div>
                    <div data-ui-map-target="consent" hidden><button type="button" data-action="ui-map#accept">Accepter</button></div>
                        <p class="ui-map__diagnostic" data-ui-map-target="diagnostic" hidden></p>
                    %s
                    <ul data-ui-map-target="list">%s</ul>
                </div>',
                $banner,
                $options['provider'],
                // What each provider hands its driver, both at once: a driver reads its own keys alone
                htmlspecialchars(json_encode([
                    'script' => $options['script'],
                    'stylesheet' => $this->url('public/css/leaflet.css'),
                    'tileUrl' => 'https://127.0.0.1:1/{z}/{x}/{y}.png',
                    'attribution' => 'OpenStreetMap',
                    'apiKey' => 'key',
                    'style' => $options['style'],
                    'maplibreScript' => $this->url('public/js/maplibre-gl.js'),
                    'maplibreWorker' => $this->url('public/js/maplibre-gl-worker.js'),
                    'maplibreStylesheet' => $this->url('public/css/maplibre-gl.css'),
                ], \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES), \ENT_QUOTES),
                $options['needsConsent'],
                $options['usable'],
                htmlspecialchars($points, \ENT_QUOTES),
                $options['select'] ? '<select class="ui-map__select" data-ui-map-target="select" data-action="change->ui-map#locate" hidden><option value="">Choisir un lieu</option><option value="0">Annecy</option><option value="1">Chamonix</option></select>' : '',
                $items
            ),
            ['ui-map' => 'map'],
            $probe,
            [
                'before' => self::HOOK . sprintf(self::CONSENT, $options['consent']) . $options['head'],
                'css' => '.ui-map__canvas { width: 600px; height: 400px; } .ui-map__spacer { height: 3000px; }',
                'fresh' => $options['fresh'],
                'settle' => 350,
            ]
        );
    }
}
