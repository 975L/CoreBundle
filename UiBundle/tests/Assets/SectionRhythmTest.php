<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Assets;

use PHPUnit\Framework\TestCase;

// The page's vertical rhythm: one step, declared on the top edge of every section-level block and nowhere else, so any two blocks are parted by exactly one. Every defect this locks was live at once on a production site - a kind left out of the rhythm sat flush against the one above it, and the two kinds padding their bottom too parted their pair by two steps.
class SectionRhythmTest extends TestCase
{
    // Read through the token, never written out: a rule carrying the value itself is one a theme cannot retune
    private const string STEP = 'var(--section-space,clamp(48px,8vw,84px))';

    private const string STEP_TIGHT = 'var(--section-space-tight,clamp(24px,4vw,48px))';

    // The three colored flats, as the compiled stylesheet names them
    private const string FLATS = '.section--bg-muted,.section--bg-primary,.section--bg-dark';

    // Its step is a margin, the band painting its own background between its own hairlines - which is also why it is a band, and left out of the step above a flat (see testABandAboveAFlatIsLeftOutOfThatStep)
    private const array SPACED_BY_MARGIN = ['.feature-bar'];

    // Laid out by their own container rather than by the page, and deliberately outside the rhythm
    private const array OUTSIDE_THE_RHYTHM = ['.hero'];

    // Every kind the margin reset names is a page-level block, and every page-level block owns a step. A kind added to the reset and left out of the rhythm is the bug ".flex-columns-section" carried.
    public function testEveryPageLevelKindOwnsAStep(): void
    {
        $css = $this->normalize('styles.min.css');

        foreach ($this->kindsNamedByTheReset($css) as $kind) {
            if (\in_array($kind, self::OUTSIDE_THE_RHYTHM, true)) {
                continue;
            }

            $property = \in_array($kind, self::SPACED_BY_MARGIN, true) ? 'margin-block-start' : 'padding-top';

            $this->assertMatchesRegularExpression(
                $this->declarationPattern($kind, $property, [self::STEP, self::STEP_TIGHT]),
                $css,
                sprintf('"%s" is a page-level block but declares no %s of its own: it sits flush against the block above it.', $kind, $property)
            );
        }
    }

    // The step is declared on the top edge only. A bottom one is added to the next block's top one and parts that pair by two - which is what .hero and .cta-band did until the rhythm was harmonized. Two exceptions, both about a flat: the flat itself, which paints down to its own edge and whose content would otherwise sit right on it, and the block standing above one, parted from it by the rule testTheBlockAboveAFlatIsPartedFromIt locks - both say "section--bg-" in their selector, which is what this test reads them by.
    public function testOnlyAFlatPadsItsBottomEdge(): void
    {
        $css = $this->normalize('styles.min.css');
        $offenders = [];

        foreach ($this->kindsNamedByTheReset($css) as $kind) {
            preg_match_all('/([^{}]*' . preg_quote($kind, '/') . '[^{}]*)\{([^}]*padding-bottom[^}]*)\}/', $css, $matches, PREG_SET_ORDER);

            foreach ($matches as $match) {
                // A flat says so in the selector itself, through .section--bg-* or the hero's own --has-bg
                if (preg_match('/section--bg-|--has-bg/', $match[1])) {
                    continue;
                }

                // The subject has to be the kind itself, not something nested under it carrying its own padding
                if (!preg_match('/' . preg_quote($kind, '/') . '[a-z0-9_-]*(\)|,|\{|:|\.)?$/', $this->subject($match[1]))) {
                    continue;
                }

                $offenders[] = $match[1];
            }
        }

        $this->assertSame([], $offenders, sprintf(
            "These page-level rules pad their bottom edge without painting a flat, parting their pair by two steps:\n- %s",
            implode("\n- ", $offenders)
        ));
    }

    // The row of cards Blocks.html.twig synthesizes around consecutive "card" blocks is a page-level block with no kind of its own for the reset to name, and its cards drop their margin inside it - so the rhythm reaches it through this rule alone, without which it sits flush against the block above.
    public function testTheBareRowOfCardsOwnsAStep(): void
    {
        $this->assertMatchesRegularExpression(
            $this->declarationPattern('.blocks>.cards', 'padding-top', [self::STEP]),
            $this->normalize('styles.min.css'),
            'A bare run of "card" blocks declares no step of its own: it sits flush against the block above it.'
        );
    }

    // Same case as the row above, and the one that hid behind a value rather than behind nothing: a "text_readmore" carries the 1em of body copy, which reads as a step where the page's own is due
    public function testTheFoldedTextOwnsAStep(): void
    {
        $this->assertMatchesRegularExpression(
            // The descendant combinator is a space, and normalize() strips every one of them
            $this->declarationPattern('.blocks.readmore', 'margin-block-start', [self::STEP]),
            $this->normalize('styles.min.css'),
            'A "text_readmore" laid out as a page-level block declares no step of its own: it sits all but flush against the block above it.'
        );
    }

    // The "form" kind hangs its own wrapper under ".blocks" and is named by no kind either: the reset has nothing to name, its root being a <div> and not the <section> the reset cancels the margin of. It was the last page-level block outside the rhythm, sitting flush against whatever stood above it - a "banner_title" declaring no gap below itself made it plain
    public function testTheFormBlockOwnsAStep(): void
    {
        $this->assertMatchesRegularExpression(
            $this->declarationPattern('.blocks>.ui-form-block', 'padding-top', [self::STEP_TIGHT]),
            $this->normalize('styles.min.css'),
            'A "form" block declares no step of its own: it sits flush against the block above it.'
        );
    }

    // The three run-of-blocks contexts, as the calculator's own measure rule reads them: a form animated on scroll or shown in the editor is the same page-level block, and a rule naming ".blocks" alone leaves both flush
    public function testTheFormBlocksStepReachesTheAnimatedAndEditableRuns(): void
    {
        $css = $this->normalize('styles.min.css');

        foreach (['.block-animation>.ui-form-block', '.block-editable>.ui-form-block'] as $selector) {
            $this->assertStringContainsString(
                $selector,
                $css,
                sprintf('The form block\'s step does not reach "%s", where a page\'s blocks are just as often rendered.', $selector)
            );
        }
    }

    // The rule above reaches the kind through one class, and the "form" kind renders through four templates: the form, the calculator, and the two notices standing in for a form that is closed or already answered. One losing the class is one block back out of the rhythm
    public function testEveryRenderingOfTheFormBlockCarriesTheWrapperClass(): void
    {
        $templates = [
            'components/Form/Form.html.twig',
            'components/Form/Calculator.html.twig',
            'components/Form/FormDisabled.html.twig',
            'components/Form/FormAlreadyAuthenticated.html.twig',
        ];

        foreach ($templates as $template) {
            $this->assertMatchesRegularExpression(
                '/<div class="ui-form-block/',
                (string) file_get_contents($this->path('templates/' . $template)),
                sprintf('"%s" no longer opens on the wrapper the form block\'s step is written against.', $template)
            );
        }
    }

    // Written as a descendant and not as a child: the kind is one an editor can dress in the site's own classes, whose wrapper is a real box and stands between the run of blocks and the fold
    public function testTheFoldedTextsStepSurvivesAWrapper(): void
    {
        $this->assertStringNotContainsString(
            '.blocks>.readmore',
            $this->normalize('styles.min.css'),
            'The fold\'s step is written as a child selector: a readmore wrapped in the site\'s own classes no longer takes it.'
        );
    }

    // The one pair the top-edge rule cannot part on its own: a flat paints its own top step inside its color, so the step that parts every other pair is invisible there and the band's edge lands on the last line of the block above it. That block carries the step instead, on the page's own ground - and a band above a band is left out of the rule, two of them being meant to touch.
    public function testTheBlockAboveAFlatIsPartedFromIt(): void
    {
        $this->assertMatchesRegularExpression(
            $this->declarationPattern($this->stepAboveAFlatSelector(), 'padding-bottom', [self::STEP]),
            $this->normalize('styles.min.css'),
            'A block laid straight above a colored flat declares no step of its own: the flat paints its top step inside its color, so the band\'s edge lands on the last line of that block.'
        );
    }

    // Both wrappers a page's blocks are rendered inside are "display: contents", so the layout sees the block where the sibling combinator, reading the DOM, sees the wrapper. Named on both ends of the pair or the step is silently dropped the day an editor ticks an animation - which is what every other rhythm rule avoids by using no sibling combinator at all
    public function testTheStepAboveAFlatSurvivesTheAnimationAndEditorWrappers(): void
    {
        $css = $this->normalize('styles.min.css');

        // The flat is the one wrapped: the block above sees the wrapper as its next sibling, so the wrapper is stepped through inside the :has()
        $this->assertStringContainsString(
            '+:is(.block-animation,.block-editable)>:is(' . self::FLATS . ')',
            $css,
            'The step above a flat is not given when the flat itself is wrapped for its entrance effect or by the editor\'s overlay.'
        );

        // The block above is the one wrapped: it is the wrapper that has the flat for a sibling, and the step has to reach the block inside it
        $this->assertMatchesRegularExpression(
            $this->declarationPattern('>:is(.block-animation,.block-editable):has(+', 'padding-bottom', [self::STEP]),
            $css,
            'The step above a flat is not given when the block above is wrapped for its entrance effect or by the editor\'s overlay.'
        );
    }

    // A :has() may not be nested inside another: written as one :is() holding a :has(), the wrapped-flat branch is dropped without a word and the step comes back only for the pairs that carry no animation - which is exactly how this rule was first written and how it silently half-worked
    public function testTheStepAboveAFlatNestsNoHasInsideAHas(): void
    {
        preg_match_all('/:has\(([^()]|\([^()]*\))*\)/', $this->normalize('styles.min.css'), $matches);

        foreach ($matches[0] as $selector) {
            $this->assertStringNotContainsString(
                ':has(',
                substr($selector, 5),
                sprintf('"%s" nests a :has() inside another, which no browser matches.', $selector)
            );
        }
    }

    // A band paints or bleeds to its own edge, so two of them touch rather than ask each other for room - and on the three carrying their step as a margin, a padding would be painted over rather than part anything
    public function testABandAboveAFlatIsLeftOutOfThatStep(): void
    {
        $subject = $this->stepAboveAFlatSelector();

        foreach (['.hero--has-bg', '.banner-title', '.feature-bar'] as $band) {
            $this->assertStringContainsString(
                $band,
                $subject,
                sprintf('"%s" bleeds to its own edge but is not excluded from the step above a flat, which would part two bands meant to touch.', $band)
            );
        }

        $this->assertStringContainsString($subject, $this->normalize('styles.min.css'));
    }

    // The rule's first selector, the pair whose two halves are plain siblings - the shape the two tests above read the rest of the rule off
    private function stepAboveAFlatSelector(): string
    {
        $bands = self::FLATS . ',.hero--has-bg,.banner-title,.feature-bar';
        $next = '+:is(' . self::FLATS . '),+:is(.block-animation,.block-editable)>:is(' . self::FLATS . ')';

        return 'main:is(.blocks,.block-animation,.block-editable)>:not(' . $bands . '):has(' . $next . ')';
    }

    // A value written out is a value no theme can reach: the rhythm has to stay retunable from one token
    public function testTheStepIsNeverWrittenOutBesideTheToken(): void
    {
        $sass = (string) file_get_contents($this->path('sass/_page-sections.scss'));
        $sass = (string) preg_replace('#//[^\n]*#', '', $sass);

        // The SCSS variables the token's own fallback is interpolated from are where the value belongs
        $sass = (string) preg_replace('/^\$section-space[a-z-]*:[^;]+;/m', '', $sass);

        $this->assertDoesNotMatchRegularExpression(
            '/clamp\(\s*48px\s*,\s*8vw\s*,\s*84px\s*\)|clamp\(\s*24px\s*,\s*4vw\s*,\s*48px\s*\)/',
            $sass,
            'sass/_page-sections.scss writes the step out instead of reading it through --section-space: a site retuning the token would leave that rule behind.'
        );
    }

    /**
     * The kinds the reset names, which is the list of everything laid out as a page-level block.
     *
     * @return list<string>
     */
    private function kindsNamedByTheReset(string $css): array
    {
        preg_match('/main:is\(\.blocks,\.block-animation,\.block-editable\)>:is\(([^)]*)\)/', $css, $matches);
        $this->assertNotEmpty($matches, 'The compiled stylesheet no longer holds the section margin reset, which this test reads the kinds off.');

        return [...explode(',', $matches[1]), ...self::SPACED_BY_MARGIN];
    }

    // Whether a kind declares the property, at the step or at the tight step
    private function declarationPattern(string $kind, string $property, array $values): string
    {
        $alternatives = implode('|', array_map(static fn (string $value): string => preg_quote($value, '/'), $values));

        return '/(^|[,{}])[^{}]*' . preg_quote($kind, '/') . '[^{}]*\{[^}]*' . preg_quote($property, '/') . ':(' . $alternatives . ')/';
    }

    // The last compound of the last selector in a list, i.e. what the rule actually applies to
    private function subject(string $selectors): string
    {
        $last = (string) strrchr(',' . $selectors, ',');

        return trim((string) preg_replace('/^.*[ >+~]/', '', trim($last, ', ')));
    }

    // The room under a section's title is read from a token, tightened on a page of short sections along with its step
    public function testTheTitleGapIsATokenTightenedWithTheStep(): void
    {
        $css = $this->normalize('styles.min.css');

        $this->assertMatchesRegularExpression('/\.section-title\{[^}]*margin:00var\(--section-title-gap,48px\)/', $css);
        $this->assertMatchesRegularExpression('/\.blocks--tight\{[^}]*--section-title-gap:var\(--section-title-gap-tight,16px\)/', $css);
    }

    // Normalized so the same assertions hold whatever the compiler wrapped
    private function normalize(string $file): string
    {
        $path = $this->path('public/css/' . $file);
        $css = (string) preg_replace('#/\*.*?\*/#s', '', (string) file_get_contents($path));

        return (string) preg_replace('/\s+/', '', $css);
    }

    private function path(string $relativePath): string
    {
        $path = \dirname(__DIR__, 2) . '/' . $relativePath;
        $this->assertFileExists($path, sprintf('"%s" is missing, the sass has not been compiled.', $relativePath));

        return $path;
    }
}
