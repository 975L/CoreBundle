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

// Emails carry no <link>, so an undeclared token makes a declaration the client drops; checks that UiBundle's email CSS declares all it reads
class EmailStylesheetTest extends TestCase
{
    public function testEveryTokenTheRulesReadIsDeclared(): void
    {
        $css = $this->compiled();

        $declared = $this->declaredTokens($css);
        $read = $this->tokensReadByRules($css);

        $missing = array_values(array_diff($read, $declared));

        $this->assertSame([], $missing, sprintf(
            'The compiled email stylesheet reads %s without declaring it - inlined into a message, those declarations are dropped.',
            implode(', ', $missing)
        ));
    }

    // A mail client resolves no custom property of its own and applies no page stylesheet, so the :root block has to travel with the rules that read it
    public function testTheStylesheetCarriesItsOwnRootBlock(): void
    {
        $this->assertStringContainsString(':root', $this->compiled(), 'The compiled email stylesheet declares no :root, so every token it reads resolves to nothing.');
    }

    // Text color is fixed: CssVariableResolver inlines the site theme on a plain white background, so var(--text) from a dark palette would be invisible
    public function testTheBlanketTextColorIsFixedRatherThanThemed(): void
    {
        // The blanket rule alone, not the "*, *::before, *::after" one setting box-sizing
        preg_match('/^\*\s*\{([^}]*)\}/m', $this->compiled(), $matches);

        $this->assertNotEmpty($matches, 'The compiled email stylesheet carries no blanket "*" rule, the test itself is broken.');
        $this->assertMatchesRegularExpression(
            '/color:\s*#[0-9a-f]{3,6}\s*;/i',
            $matches[1],
            'The email blanket rule reads a themed color: against the fixed white background, a dark palette sends an unreadable message.'
        );
    }

    // Fixed for the same reason: --label-color mixes --text and --background, which on a dark admin palette is near-white on white
    public function testTheMutedTextColorIsFixedRatherThanThemed(): void
    {
        preg_match('/\.text-muted\s*\{([^}]*)\}/', $this->compiled(), $matches);

        $this->assertNotEmpty($matches, 'The compiled email stylesheet carries no ".text-muted" rule, the test itself is broken.');
        $this->assertMatchesRegularExpression(
            '/color:\s*#[0-9a-f]{3,6}\s*;/i',
            $matches[1],
            'The email ".text-muted" rule reads a themed color: mixed out of the site palette, it lands a near-white grey on the fixed white of a message.'
        );
    }

    // The page layer has no place here: an email is laid out in tables, and a client that ignores these collapses the layout rather than degrading it
    public function testTheStylesheetAvoidsWhatMailClientsDrop(): void
    {
        $css = $this->compiled();

        foreach (['display: flex', 'display: grid', 'aspect-ratio', 'object-fit', 'position: absolute'] as $unsupported) {
            $this->assertStringNotContainsString($unsupported, $css, sprintf('The compiled email stylesheet uses "%s", which mail clients do not lay out.', $unsupported));
        }
    }

    /** @return string[] */
    private function declaredTokens(string $css): array
    {
        preg_match_all('/^\s*(--[a-z0-9-]+):/m', $css, $matches);

        return array_unique($matches[1]);
    }

    // Only var() reads in painting rules without fallback; a fallback like "var(--alert-max-width, 700px)" is an intended override hook
    /** @return string[] */
    private function tokensReadByRules(string $css): array
    {
        $rules = (string) preg_replace('/:root\s*\{[^}]*\}/', '', $css);
        preg_match_all('/var\(\s*(--[a-z0-9-]+)\s*\)/', $rules, $matches);

        return array_unique($matches[1]);
    }

    private function compiled(): string
    {
        $path = \dirname(__DIR__, 2) . '/public/css/emails.css';
        $this->assertFileExists($path, 'emails.css is missing, the sass has not been compiled.');

        return (string) file_get_contents($path);
    }
}
