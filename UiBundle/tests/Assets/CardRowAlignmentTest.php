<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Assets;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// Cards in a row share top and height only if reached through "display: contents" wrappers and if the flip card's inner fills its box
class CardRowAlignmentTest extends TestCase
{
    // "display: contents" wrappers never become flex items but stay in the DOM for child combinators; they are styled in two separate sheets
    private const array TRANSPARENT_WRAPPERS = [
        'block-animation' => ['animations.css', 'animations.min.css'],
        'block-editable' => ['styles.css', 'styles.min.css'],
    ];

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

    // Cards drop their margin inside a row via a descendant selector, since "> " missed cards wrapped for animation or the editor overlay
    #[DataProvider('stylesheetProvider')]
    public function testTheRowResetsAMarginThroughTheTransparentWrappers(string $file): void
    {
        $css = $this->normalize($file);

        $this->assertMatchesRegularExpression('/\.cards \.card\{margin:0[;}]/', $css, sprintf('"%s" no longer resets a card\'s margin inside a row.', $file));
        $this->assertMatchesRegularExpression('/\.cards \.flip-card\{margin-block:0[;}]/', $css, sprintf('"%s" no longer resets a flip card\'s margin inside a row.', $file));

        $this->assertStringNotContainsString('.cards>.card{', $css, sprintf('"%s" resets a card\'s margin with a child combinator, which misses every card carrying an animation.', $file));
        $this->assertStringNotContainsString('.cards>.flip-card{', $css, sprintf('"%s" resets a flip card\'s margin with a child combinator, which misses every card carrying an animation.', $file));
    }

    // Non-card items with ".width-*" auto margins would drift to the middle of a last row; the child combinator is intended, cards being reset above
    #[DataProvider('stylesheetProvider')]
    public function testTheRowResetsTheMarginOfWhatIsNotACard(string $file): void
    {
        $this->assertMatchesRegularExpression(
            '/\.cards>:not\(\.card,\.flip-card\)\{margin:0[;}]/',
            $this->normalize($file),
            sprintf('"%s" no longer resets the margin of a row item that is not a card, so a ".width-*" thumbnail spreads its own line.', $file)
        );
    }

    // The wrappers themselves generate no box, so the card stays the flex item the row stretches - the reset above is only needed because they stay in the DOM the selector is read against
    public function testTheWrappersGenerateNoBoxOfTheirOwn(): void
    {
        foreach (self::TRANSPARENT_WRAPPERS as $wrapper => $files) {
            foreach ($files as $file) {
                $this->assertMatchesRegularExpression(
                    sprintf('/\.%s\{[^}]*display:contents/', $wrapper),
                    $this->normalize($file),
                    sprintf('"%s" gives ".%s" a box of its own, so it becomes the flex item and the card inside it stops being stretched by the row.', $file, $wrapper)
                );
            }
        }
    }

    // A grid lets the inner and both faces fill the row's height, else shorter cards paint their own heights and look like different shapes
    #[DataProvider('stylesheetProvider')]
    public function testAFlipCardIsPaintedOnTheHeightTheRowGaveIt(string $file): void
    {
        $this->assertMatchesRegularExpression(
            '/\.flip-card\{[^}]*display:grid/',
            $this->normalize($file),
            sprintf('"%s" no longer stretches a flip card\'s inner to the card\'s own box, so a row of cards paints as many heights as it holds contents.', $file)
        );
    }

    // Whitespace is collapsed, not stripped, since a space between classes is the descendant combinator this file tests
    private function normalize(string $file): string
    {
        $css = (string) preg_replace('#/\*.*?\*/#s', '', (string) file_get_contents($this->path('public/css/' . $file)));
        $css = (string) preg_replace('/\s+/', ' ', $css);

        return (string) preg_replace('/ *([{};:,>]) */', '$1', $css);
    }

    private function path(string $relativePath): string
    {
        $path = \dirname(__DIR__, 2) . '/' . $relativePath;
        $this->assertFileExists($path, sprintf('"%s" is missing, the sass has not been compiled.', $relativePath));

        return $path;
    }
}
