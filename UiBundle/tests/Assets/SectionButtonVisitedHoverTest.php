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

// The theme's "a:visited:hover" outranks a bare ":hover" class, so each section button repeats its hover under ":visited", else a visited link's label turns the link colour on hover
class SectionButtonVisitedHoverTest extends TestCase
{
    /**
     * @return array<string, array{string}>
     */
    public static function stylesheetProvider(): array
    {
        return [
            'styles.css' => ['styles.css'],
            'styles.min.css' => ['styles.min.css'],
        ];
    }

    // The visited selector shares the hover rule, so both paint the same label colour
    #[\PHPUnit\Framework\Attributes\DataProvider('stylesheetProvider')]
    public function testEachSectionButtonHoverAlsoCoversTheVisitedState(string $file): void
    {
        $path = \dirname(__DIR__, 2) . '/public/css/' . $file;
        $this->assertFileExists($path, sprintf('"%s" is missing, the sass has not been compiled.', $file));
        $css = (string) preg_replace('/\s+/', '', (string) file_get_contents($path));

        foreach (['primary', 'ghost', 'dark'] as $variant) {
            $selector = '.section-btn--' . $variant;
            $this->assertMatchesRegularExpression(
                '/' . preg_quote($selector . ':hover,' . $selector . ':visited:hover{', '/') . '[^}]*color:/',
                $css,
                sprintf('"%s" no longer gives "%s:visited:hover" its hover colour.', $file, $selector)
            );
        }
    }
}
