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

// The scaffolded ui.css copies token defaults by hand and drifts; unlike SiteBundle's test via vendor/, this one needs no vendor
class ScaffoldThemeTest extends TestCase
{
    // Admin-editable from the backoffice, so listing them would hand the palette to this file's editor
    private const array ADMIN_EDITABLE = [
        '--primary',
        '--secondary',
        '--background',
        '--text',
        '--font-family-title',
        '--font-family-body',
        '--font-family-accent',
    ];

    // Written by JS on the element itself, never read off :root, so a value here would apply to nothing
    private const array RUNTIME_ONLY = [
        '--image-compare-position',
        '--slider-freeflow-vw',
    ];

    // Skips "--c975l-" (compiled into site-theme.css), "--bs-" (EasyAdmin) and "--bottom-bar-height", which other bundles set on the body
    private const array NOT_THEMABLE = [
        '--bottom-bar-height',
        '--bs-body-bg',
        '--bs-body-color',
        '--bs-border-color',
        '--bs-font-monospace',
        '--bs-primary',
        '--bs-secondary-bg',
        '--bs-secondary-color',
        '--bs-tertiary-bg',
        '--bs-warning-bg-subtle',
        '--bs-warning-border-subtle',
        '--c975l-button-color',
        '--c975l-button-color-dark-mode',
        '--c975l-button-icon-invert',
        '--c975l-button-icon-invert-dark-mode',
        '--c975l-button-link-color',
        '--c975l-button-link-color-dark-mode',
        '--c975l-button-secondary-color',
        '--c975l-button-secondary-color-dark-mode',
        '--c975l-button-secondary-icon-invert',
        '--c975l-button-secondary-icon-invert-dark-mode',
        '--c975l-color-background',
        '--c975l-color-primary',
        '--c975l-color-primary-ink',
        '--c975l-color-secondary',
        '--c975l-color-text',
        '--c975l-font-family-accent',
        '--c975l-font-family-body',
        '--c975l-font-family-title',
        '--form-fieldset-border-color',
    ];

    // Variant tokens (flats, accent hues, rating glyphs, ratios, radius, shadow) stay off :root, else one value would flatten every variant
    private const array PER_VARIANT = [
        '--section-background',
        '--section-text',
        '--section-text-soft',
        '--section-accent',
        '--section-border',
        '--section-overlay',
        '--card-accent',
        '--card-accent-color',
        '--card-accent-invert',
        '--flip-card-accent',
        '--flip-card-ratio',
        '--rating-icon-on',
        '--block-radius',
        '--block-shadow',
    ];

    // SiteBundle's unlayered :root beats this @layer for these three, so the scaffold shows its value; empty this list once SiteBundle stops
    private const array SITE_BUNDLE_OVERRIDES = [
        '--button-background-primary',
        '--button-background-secondary',
        '--button-secondary-color',
    ];

    // A. Every token the bundle declares is offered, so the file stays the single place to look
    public function testScaffoldOffersEveryDeclaredToken(): void
    {
        $missing = array_values(array_diff(
            array_keys($this->compiledRoot()),
            array_keys($this->scaffoldTokens()),
            self::ADMIN_EDITABLE,
            self::RUNTIME_ONLY
        ));

        $this->assertSame([], $missing, sprintf(
            'sass/_tokens.scss declares %s that the scaffolded ui.css never mentions: a design has no way to discover them short of reading the compiled stylesheet.',
            implode(', ', $missing)
        ));
    }

    // B. What the scaffold shows as a default really is the one in force
    public function testScaffoldValuesMatchTheCompiledDefaults(): void
    {
        $compiled = $this->compiledRoot();
        $drifted = [];
        foreach ($this->scaffoldTokens() as $name => $value) {
            if (in_array($name, self::SITE_BUNDLE_OVERRIDES, true)) {
                continue;
            }
            if (isset($compiled[$name]) && $compiled[$name] !== $value) {
                $drifted[] = sprintf('%s (bundle: "%s", scaffold: "%s")', $name, $compiled[$name], $value);
            }
        }

        $this->assertSame([], $drifted, sprintf(
            "The scaffolded ui.css no longer mirrors sass/_tokens.scss:\n- %s",
            implode("\n- ", $drifted)
        ));
    }

    // C. Nothing is ever active, a value here outliving any later change to the bundle's default
    public function testScaffoldShipsEverythingCommentedOut(): void
    {
        $bare = (string) preg_replace('#/\*.*?\*/#s', '', $this->scaffoldSource());

        preg_match_all('/^\s*(--[a-z0-9-]+):/m', $bare, $matches);

        $this->assertSame([], $matches[1], sprintf(
            'The scaffolded ui.css declares %s outside a comment: a fresh site would freeze that value instead of following the bundle.',
            implode(', ', $matches[1])
        ));
    }

    // The scaffold uses the bundle's selector, since under data-theme a ":root" value would lose to the bundle default on that element
    public function testScaffoldDeclaresOnTheSameSelectorAsTheBundle(): void
    {
        $this->assertStringContainsString(':root, [data-theme] {', $this->scaffoldSource(), 'The scaffolded ui.css must open on ":root, [data-theme]", the selector sass/_tokens.scss declares its defaults on.');
    }

    // D. A token read with an inline fallback never reaches :root, so test A above is blind to it - and that is exactly how --contact-details-col-min stayed out of the scaffold for a release
    public function testScaffoldOffersEveryTokenReadWithAnInlineFallback(): void
    {
        $missing = array_values(array_diff(
            $this->tokensReadFromSass(),
            array_keys($this->scaffoldTokens()),
            array_keys($this->compiledRoot()),
            self::ADMIN_EDITABLE,
            self::RUNTIME_ONLY,
            self::NOT_THEMABLE,
            self::PER_VARIANT
        ));

        $this->assertSame([], $missing, sprintf(
            'The sass reads %s with a fallback, so no :root ever carries it and the scaffolded ui.css never offers it: a design has no way to discover it.',
            implode(', ', $missing)
        ));
    }

    // The tokens the bundle declares, read off the compiled stylesheet rather than the sass so the test sees what a browser sees: they sit in "@layer ui-defaults", which any unlayered :root overrides
    /** @return array<string, string> */
    private function compiledRoot(): array
    {
        $css = (string) file_get_contents(dirname(__DIR__, 2) . '/public/css/styles.css');

        $this->assertSame(1, preg_match('/@layer ui-defaults \{\s*:root, \[data-theme\] \{(.*?)\n  \}/s', $css, $block), 'public/css/styles.css no longer opens with a "@layer ui-defaults" ":root, [data-theme]" block: recompile the sass, or update this test to the new shape.');

        preg_match_all('/(--[a-z0-9-]+):\s*(.+?);/', $block[1], $matches, PREG_SET_ORDER);

        $tokens = [];
        foreach ($matches as $match) {
            $tokens[$match[1]] = trim($match[2]);
        }

        return $tokens;
    }

    // The tokens the scaffold offers, every one of them commented out - which is what test C enforces.
    /** @return array<string, string> */
    private function scaffoldTokens(): array
    {
        preg_match_all('#/\* (--[a-z0-9-]+):\s*(.+?);\s*\*/#', $this->scaffoldSource(), $matches, PREG_SET_ORDER);

        $tokens = [];
        foreach ($matches as $match) {
            $tokens[$match[1]] = trim($match[2]);
        }

        return $tokens;
    }

    // Every "var(--x, …)" the bundle reads, the fallback being where such a token's default lives.
    /** @return string[] */
    private function tokensReadFromSass(): array
    {
        $names = [];
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(dirname(__DIR__, 2) . '/sass'));

        foreach ($files as $file) {
            if ('scss' !== $file->getExtension()) {
                continue;
            }

            preg_match_all('/var\(\s*(--[a-z0-9-]+)\s*,/', (string) file_get_contents($file->getPathname()), $matches);
            foreach ($matches[1] as $name) {
                $names[$name] = true;
            }
        }

        $this->assertNotSame([], $names, 'No "var(--x, …)" found under sass/: the directory moved, and this test would pass blind.');

        return array_keys($names);
    }

    private function scaffoldSource(): string
    {
        return (string) file_get_contents(dirname(__DIR__, 2) . '/scaffold/assets/styles/themes/ui.css');
    }
}
