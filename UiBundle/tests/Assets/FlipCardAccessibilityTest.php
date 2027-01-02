<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Assets;

use c975L\UiBundle\Form\Block\FlipCardType;
use PHPUnit\Framework\TestCase;

// The 3D fold hides the back only visually; keyboard, screen reader and no-JS support span three files, each checked against the others' contract
class FlipCardAccessibilityTest extends TestCase
{
    private const string CONTROLLER_JS = 'assets/js/flip-card.js';
    private const string BARREL = 'assets/controllers.js';
    private const string COMPONENT = 'templates/components/FlipCard/FlipCard.html.twig';
    private const string STYLESHEET = 'sass/_flip-card.scss';

    // Public pages only, and lazily: the barrel imports it on demand, for a document that actually holds one
    public function testTheControllerIsRegisteredAsALazyFrontControllerNamedAfterWhatTheTemplateWrites(): void
    {
        $barrel = $this->read(self::BARREL);

        $this->assertStringContainsString("flipCard: () => import('./js/flip-card.js'),", $barrel);
        $this->assertStringContainsString('data-controller="flipCard"', $this->read(self::COMPONENT));
    }

    // backface-visibility hides the face turned away from the eye and from nothing else - its buttons stay in the tab order and in the accessibility tree until "inert" takes them out
    public function testTheFaceTurnedAwayIsMadeInert(): void
    {
        $controller = $this->read(self::CONTROLLER_JS);

        $this->assertStringContainsString('static targets = ["face"];', $controller);
        $this->assertStringContainsString('face.toggleAttribute("inert"', $controller);
        $this->assertStringContainsString('data-flipCard-target="face"', $this->read(self::COMPONENT));
    }

    // Turning removes the focused button from the tab order, so focus moves to the revealed face or keyboard users are dropped to the top
    public function testFocusFollowsTheRevealedFace(): void
    {
        $this->assertStringContainsString('.querySelector(".flip-card-toggle")?.focus();', $this->read(self::CONTROLLER_JS));
    }

    // A real <button> over the face title with no label of its own, so its accessible name must say which side comes up and which card
    public function testTheToggleIsARealButtonNamingBothTheSideItRevealsAndTheCard(): void
    {
        $component = $this->read(self::COMPONENT);

        $this->assertStringContainsString('<button type="button" class="flip-card-toggle', $component);
        $this->assertStringContainsString('aria-label="{{ showBack }}{% if title|default(\'\') %} : {{ title }}{% endif %}"', $component);
        $this->assertStringContainsString('aria-label="{{ showFront }}{% if backTitle|default(\'\') %} : {{ backTitle }}{% endif %}"', $component);
        $this->assertStringContainsString("{% set showBack = 'label.flip_card_show_back'|trans({}, 'ui') %}", $component);
        $this->assertStringContainsString("{% set showFront = 'label.flip_card_show_front'|trans({}, 'ui') %}", $component);
    }

    // The whole face is the control: the toggle fills it, so the gesture is the one these cards have always asked for - click the card, anywhere on it, and it turns
    public function testTheWholeFaceIsWhatTurnsTheCard(): void
    {
        $this->assertStringContainsString('position: relative;', $this->declarationsOf('.flip-card-face'));

        $toggle = $this->declarationsOf('.flip-card-toggle');
        $this->assertStringContainsString('position: absolute;', $toggle);
        $this->assertStringContainsString('inset: 0;', $toggle);
        $this->assertStringContainsString('cursor: pointer;', $toggle);
    }

    // The toggle sits under the content, which lets the pointer through to it - a heading and a rich text are not phrasing content, so a <button> wrapping either would be invalid where layering them is not
    public function testTheContentLetsThePointerThroughExceptWhereItIsItselfAControl(): void
    {
        $this->assertStringContainsString('z-index: 0;', $this->declarationsOf('.flip-card-toggle'));

        $content = $this->declarationsOf(".flip-card-title,\n.flip-card-body");
        $this->assertStringContainsString('pointer-events: none;', $content);
        $this->assertStringContainsString('z-index: 1;', $content);

        // A verso commonly holds the very links the card exists to offer: they must not turn it over instead
        $this->assertStringContainsString('pointer-events: auto;', $this->declarationsOf('.flip-card-body summary'));
    }

    // A hit area nothing paints is invisible to a keyboard without a ring of its own: the face's own title shows no focus, being a heading the button merely covers
    public function testTheInvisibleToggleStillShowsAFocusRing(): void
    {
        $this->assertStringContainsString('outline', $this->declarationsOf('.flip-card-toggle:focus-visible'));
    }

    // The kind shares only the ".cards" row and measure, not ".card", which once added a header band and retuned every flip card with cards
    public function testTheFlipCardBorrowsNothingFromTheCard(): void
    {
        // "flip-" excluded first, or every ".flip-card-body" below would read as the card's own ".card-body"
        $component = str_replace('flip-card', 'twoSided', $this->read(self::COMPONENT));

        foreach (['card-header', 'card-body', 'card-data', 'card--accent-'] as $cardClass) {
            $this->assertStringNotContainsString($cardClass, $component, sprintf('"%s" reaches back into ".card" through "%s".', self::COMPONENT, $cardClass));
        }
        $this->assertDoesNotMatchRegularExpression('/class="[^"]*\bcard\b/', $component);

        $adapter = $this->read('templates/blocks/FlipCard.html.twig');
        $this->assertStringContainsString("'flip-card--accent-' ~ accent", $adapter);
        $this->assertStringNotContainsString('card--accent-', str_replace('flip-card--accent-', '', $adapter), 'The block adapter still writes the card\'s own accent classes.');

        // Selectors only, comments stripped: this file says the word ".card" a lot, explaining what it does not do
        foreach (array_keys($this->declarationsByRule($this->stylesheetWithoutComments())) as $selector) {
            // "(?!\w)" is what tells ".card-header" (flagged) from ".cards", the shared row (allowed) and from ".flip-card-body", this kind's own (allowed, the prefix failing the group before it)
            $this->assertDoesNotMatchRegularExpression('/(^|[\s,>])\.card(?!\w)/', trim($selector), sprintf('"%s" styles a ".card" from "%s".', self::STYLESHEET, trim($selector)));
        }
    }

    // The fold is pure CSS from first paint, else faces stack until the module loads and flash the verso; only the toggles wait for the controller
    public function testTheCardIsPaintedAlreadyFoldedAndOnlyItsButtonsWaitForTheController(): void
    {
        $stylesheet = $this->read(self::STYLESHEET);
        $controller = $this->read(self::CONTROLLER_JS);

        $this->assertStringNotContainsString('flip-card--js', $stylesheet, 'The fold is gated behind a class JS adds, so the two faces are painted unfolded until it lands.');
        $this->assertStringNotContainsString('flip-card--js', $controller);
        $this->assertStringContainsString('backface-visibility: hidden;', $this->declarationsOf('.flip-card-face'));
        $this->assertStringContainsString('transform-style: preserve-3d;', $this->declarationsOf('.flip-card-inner'));

        $this->assertStringContainsString('button.removeAttribute("hidden")', $controller);
        $this->assertStringContainsString('data-action="flipCard#toggle"', $this->read(self::COMPONENT));
        $this->assertStringContainsString(' hidden>', $this->read(self::COMPONENT));
    }

    // Without JS the fold is undone via "@media (scripting: none)" so the back stays reachable; a <noscript><style> is invalid outside head
    public function testABrowserRunningNoJsGetsTheFoldUndone(): void
    {
        $stylesheet = $this->read(self::STYLESHEET);

        $this->assertStringNotContainsString('<noscript>', $this->read(self::COMPONENT), 'The fallback is back in the markup, where a <style> element is invalid.');
        $this->assertStringContainsString('@media (scripting: none)', $stylesheet);

        // The block is last in the file on purpose: a media query adds no specificity, so source order alone is what beats the folded rules above it
        $fallback = substr($stylesheet, strpos($stylesheet, '@media (scripting: none)'));
        foreach (['display: block;', 'content: none;', 'backface-visibility: visible;', 'transform: none;'] as $declaration) {
            $this->assertStringContainsString($declaration, $fallback, sprintf('The fallback leaves "%s" undeclared, so that face stays unreachable.', $declaration));
        }
    }

    // Both moves are decoration: the faces still swap and the card still says it can be turned for a visitor who asked their system for less motion, they just stop spinning and swaying to get there
    public function testTheTurnAndTheSwayAreBothDroppedUnderReducedMotion(): void
    {
        $stylesheet = $this->read(self::STYLESHEET);

        $this->assertStringContainsString('@media (prefers-reduced-motion: reduce)', $stylesheet);
        $this->assertMatchesRegularExpression('/@media \(prefers-reduced-motion: reduce\) \{.*transition: none;.*\}/s', $stylesheet);
        $this->assertMatchesRegularExpression('/@media \(prefers-reduced-motion: reduce\) \{.*animation: none;.*\}/s', $stylesheet);
    }

    // The sway is the catalogue's own keyframes, and it runs under the pointer only - never on its own, so nothing here is moving content a visitor would have to be given a way to stop
    public function testTheSwayIsTheSharedKeyframesAndOnlyRunsUnderThePointer(): void
    {
        $this->assertStringContainsString('@keyframes rotateY5deg', $this->read('sass/_animations.scss'));

        foreach ($this->declarationsByRule($this->read(self::STYLESHEET)) as $selector => $declarations) {
            if (!str_contains($declarations, 'animation: rotateY5deg')) {
                continue;
            }

            $this->assertStringContainsString(':hover', $selector, 'The sway must be bound to the pointer, not started on its own.');
            // These keyframes write the whole transform, so on a turned card they would drop the back face back to the front at every cycle - the rotateY(180deg) holding it up is the same property
            $this->assertStringContainsString(':not(.is-flipped)', $selector, 'The sway must stay off the turned card.');
            // Sway and turn use separate elements, since an animation on ".flip-card-inner" would override the click's transition while the pointer is on it
            $this->assertStringEndsWith('.flip-card-front', trim($selector), 'The sway must run on the front face, never on the element whose transform the turn transitions.');

            return;
        }

        self::fail(sprintf('"%s" no longer runs the shared "rotateY5deg" keyframes at all.', self::STYLESHEET));
    }

    // In "preserve-3d" the swaying face's back half sits behind the inner box and loses hit tests, so clicks on that half are ignored
    public function testTheSwayNeverTakesHalfTheCardOutOfReachOfThePointer(): void
    {
        $this->assertStringContainsString('pointer-events: none;', $this->declarationsOf('.flip-card-inner'), 'The inner keeps its own hit area, which swallows the click over whichever half of the swaying face is turned behind it.');
        $this->assertStringContainsString('pointer-events: auto;', $this->declarationsOf('.flip-card-face'), 'Both faces must take the pointer back from the inner, or the toggle filling them answers nothing at all.');
    }

    // The turn mark is gated on the toggle, which only exists with a verso and stays hidden until the controller unhides it
    public function testTheHintIsGatedOnAToggleThatIsLive(): void
    {
        $hint = $this->declarationsOf('.flip-card-face:has(.flip-card-toggle:not([hidden]))::after');

        $this->assertStringContainsString('content: "";', $hint);
        // Masked, not served: the shape is painted by "background-color" and follows the accent an editor picked, where a fill baked into the data URI would stay one color across the thirteen
        $this->assertStringContainsString('mask-image: $hint;', $hint);
        $this->assertStringContainsString('background-color: var(--flip-card-accent, var(--primary));', $hint);
        $this->assertStringNotContainsString('background-image', $hint, 'The mark is painted from the file\'s own fill, so it stops following the accent.');
        $this->assertStringContainsString('--flip-card-hint-size:', $this->read('sass/_tokens.scss'));
    }

    // The mark shows only on pointer hover, and on keyboard focus of the toggle, a card at rest staying as designed
    public function testTheHintIsSummonedByThePointerAndByTheFocusRing(): void
    {
        $this->assertStringContainsString('opacity: 0;', $this->declarationsOf('.flip-card-face:has(.flip-card-toggle:not([hidden]))::after'));

        foreach (['.flip-card:hover .flip-card-face::after', '.flip-card-face:has(.flip-card-toggle:focus-visible)::after'] as $selector) {
            $raised = false;
            foreach ($this->declarationsByRule($this->read(self::STYLESHEET)) as $key => $declarations) {
                if (str_contains($key, $selector) && str_contains($declarations, 'opacity: 1;')) {
                    $raised = true;
                }
            }

            $this->assertTrue($raised, sprintf('"%s" never brings the mark up for "%s".', self::STYLESHEET, $selector));
        }
    }

    // Touch devices get neither sway nor hover, so the mark is drawn from the start as the only sign of a verso
    public function testTheHintIsDrawnFromTheStartWhereNoPointerCanHover(): void
    {
        $stylesheet = $this->read(self::STYLESHEET);

        // Asks the browser for the primary pointer's ability rather than sniffing the device, which is wrong on touch laptops and mouse-driven tablets
        $this->assertMatchesRegularExpression(
            '/@media \(hover: none\) and \(pointer: coarse\) \{\s*\.flip-card-face:has\(\.flip-card-toggle:not\(\[hidden\]\)\)::after \{\s*opacity: 1;/',
            $stylesheet,
            'A card on a touch screen shows nothing at all saying it turns: neither the hover that fades the mark in nor the sway ever happens there.',
        );

        // A media query adds no specificity, so the rest rule it undoes has to come first - the two reveals carry that same specificity and ask for the same value, so nothing here fights them
        $this->assertLessThan(
            strpos($stylesheet, '@media (hover: none) and (pointer: coarse)'),
            strpos($stylesheet, 'opacity: 0;'),
            'The rest rule now comes after the query undoing it, and wins on source order.',
        );
    }

    // The mark is drawn on the face, since the toggle's ::after would be painted over by the body unless a permanent gutter were kept on every card
    public function testTheHintIsLiftedOverTheContentRatherThanGivenAGutter(): void
    {
        $hint = $this->declarationsOf('.flip-card-face:has(.flip-card-toggle:not([hidden]))::after');

        $this->assertStringContainsString('z-index: 2;', $hint);
        // Over the content, it would otherwise take the click over the one corner of the face that has to keep turning the card
        $this->assertStringContainsString('pointer-events: none;', $hint);
        $this->assertStringNotContainsString('padding-bottom: calc(var(--flip-card-hint-size)', $this->read(self::STYLESHEET), 'The faces hold a gutter open for a mark that is only ever painted under the pointer.');
    }

    // A ratio holds the row open via an empty cell-mate, so a face with more content grows past it instead of clipping or scrolling
    public function testARatioIsAFloorUnderTheCardRatherThanACrop(): void
    {
        $stylesheet = $this->read(self::STYLESHEET);

        $this->assertMatchesRegularExpression('/\.flip-card-ratio-3-2 \{\s*--flip-card-ratio: 3 \/ 2;\s*\}/', $stylesheet);
        $this->assertMatchesRegularExpression('/\.flip-card-inner::before \{[^}]*aspect-ratio: var\(--flip-card-ratio, auto\);/s', $stylesheet);

        foreach (['overflow: hidden', 'overflow: auto', 'height: 100%'] as $crop) {
            $this->assertStringNotContainsString($crop, $stylesheet, sprintf('"%s" clips a face instead of letting it grow past the ratio.', self::STYLESHEET));
        }
    }

    // Written by the component from the form's closed list of choices, never from stored block data, so an unknown ratio renders no shape
    public function testTheRatioClassIsMatchedRatherThanBuiltFromStoredData(): void
    {
        $offered = array_values(array_filter(FlipCardType::RATIO_CHOICES, static fn (string $ratio): bool => 'free' !== $ratio));
        $closedList = "['" . implode("', '", $offered) . "']";

        $this->assertStringContainsString("{% set ratioClass = ratio|default('free') in " . $closedList . " ? 'flip-card-ratio-' ~ ratio : '' %}", $this->read(self::COMPONENT));
    }

    // Every shape the edit screen offers has a class to write, the card format included: a value stored by the form and declared nowhere in the sheet leaves the card with no ratio at all
    public function testEveryOfferedRatioIsDeclaredByTheStylesheet(): void
    {
        $stylesheet = $this->read(self::STYLESHEET);

        foreach (FlipCardType::RATIO_CHOICES as $ratio) {
            if ('free' === $ratio) {
                continue;
            }

            $this->assertStringContainsString('.flip-card-ratio-' . $ratio . ' {', $stylesheet, sprintf('"%s" offers the "%s" ratio and declares no class for it.', self::STYLESHEET, $ratio));
        }

        // The one shape a slider has no use for, written as the millimetres of the ID-1 format rather than rounded to 3/2
        $this->assertMatchesRegularExpression('/\.flip-card-ratio-credit-card \{\s*--flip-card-ratio: 856 \/ 540;\s*\}/', $stylesheet);
    }

    // Blocks of both card kinds share one ".cards" row rather than each opening its own
    public function testAFlipCardJoinsTheSameRowAsAPlainCard(): void
    {
        $blocks = $this->read('templates/components/Blocks/Blocks.html.twig');

        $this->assertStringContainsString("{% set cardKinds = ['card', 'flip_card'] %}", $blocks);
        $this->assertStringContainsString('{% set isCard = block.kind in cardKinds %}', $blocks);
    }

    // Rule bodies keyed by selector. Top-level rules only: anything nested in an at-rule is indented, and the two checks reading this are about what applies unconditionally.
    /** @return array<string, string> */
    private function declarationsByRule(string $stylesheet): array
    {
        preg_match_all('/^([^@\s][^{]*)\{([^}]*)\}/m', $stylesheet, $matches, PREG_SET_ORDER);

        $rules = [];
        foreach ($matches as $match) {
            $rules[trim($match[1])] = $match[2];
        }

        $this->assertNotEmpty($rules, 'No rule read at all, the test itself is broken.');

        return $rules;
    }

    // Concatenates all declarations of a selector, written in several rules on purpose; matched by suffix since a "//" comment is swallowed into the selector
    private function declarationsOf(string $selector): string
    {
        $found = [];
        foreach ($this->declarationsByRule($this->read(self::STYLESHEET)) as $key => $declarations) {
            if (str_ends_with(trim($key), $selector)) {
                $found[] = $declarations;
            }
        }

        if ([] === $found) {
            self::fail(sprintf('"%s" declares no "%s" rule at all.', self::STYLESHEET, $selector));
        }

        return implode("\n", $found);
    }

    // Comments carry the word ".card" all over this file, saying what the kind deliberately does not reuse
    private function stylesheetWithoutComments(): string
    {
        return (string) preg_replace(['#/\*.*?\*/#s', '#^\s*//.*$#m'], '', $this->read(self::STYLESHEET));
    }

    private function read(string $relativePath): string
    {
        $path = \dirname(__DIR__, 2) . '/' . $relativePath;
        $this->assertFileExists($path);

        return (string) file_get_contents($path);
    }
}
