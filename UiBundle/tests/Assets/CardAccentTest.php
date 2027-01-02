<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Assets;

use c975L\UiBundle\Form\BlockAccentChoiceType;
use PHPUnit\Framework\TestCase;

// "card--accent-<hue>" only points --card-accent at its token; ".card" and ".card-header" paint it, unaccented cards staying --primary and neutral border
class CardAccentTest extends TestCase
{
    // White falls under 4.5:1 on these five, so they carry dark text and stop the icon's inversion with it
    private const array DARK_TEXT_HUES = ['orange', 'tangerine', 'yellow', 'lime', 'teal'];

    // Dark enough for white, stated so they never inherit the header's fallback, the ink of a primary that may be pale
    private const array WHITE_TEXT_HUES = ['red', 'green', 'cyan', 'blue', 'indigo', 'violet', 'pink', 'sepia', 'grey'];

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

    // Every hue the picker offers has to reach a rule, or a stored value colors nothing at all
    #[\PHPUnit\Framework\Attributes\DataProvider('stylesheetProvider')]
    public function testEveryHuePointsTheAccentAtItsOwnToken(string $file): void
    {
        $css = $this->normalize($file);

        foreach (BlockAccentChoiceType::CHOICES as $hue) {
            $this->assertMatchesRegularExpression(
                sprintf('/\.card--accent-%s\{[^}]*--card-accent:var\(--block-accent-%s\)/', $hue, $hue),
                $css,
                sprintf('"%s" leaves the "%s" accent without a rule setting --card-accent.', $file, $hue)
            );
        }
    }

    // Flip cards and portfolio cards carry classes of their own, which a hue added to the picker has to reach too
    #[\PHPUnit\Framework\Attributes\DataProvider('stylesheetProvider')]
    public function testEveryHueReachesTheFlipCardAndThePortfolio(string $file): void
    {
        $css = $this->normalize($file);

        foreach (BlockAccentChoiceType::CHOICES as $hue) {
            $this->assertStringContainsString(sprintf('.flip-card--accent-%s{--flip-card-accent:var(--block-accent-%s)', $hue, $hue), $css);
            $this->assertStringContainsString(sprintf('.portfolio-grid__project--accent-%s{--portfolio-grid-accent:var(--block-accent-%s)', $hue, $hue), $css);
        }
    }

    // Each template matches the stored value against its own list, so a hue missing there is offered and never painted
    #[\PHPUnit\Framework\Attributes\TestWith(['blocks/Card.html.twig'])]
    #[\PHPUnit\Framework\Attributes\TestWith(['blocks/FlipCard.html.twig'])]
    #[\PHPUnit\Framework\Attributes\TestWith(['components/Portfolio/Grid.html.twig'])]
    public function testEveryTemplateAcceptsTheHuesThePickerOffers(string $template): void
    {
        $this->assertStringContainsString(
            sprintf("in ['%s']", implode("', '", BlockAccentChoiceType::CHOICES)),
            (string) file_get_contents($this->path('templates/' . $template))
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('stylesheetProvider')]
    public function testTheHeaderBandIsWhatPaintsTheAccent(string $file): void
    {
        $css = $this->normalize($file);

        $this->assertMatchesRegularExpression(
            '/\.card-header,h2\.card-header\{[^}]*background-color:var\(--card-accent,var\(--primary\)\)/',
            $css,
            sprintf('"%s" no longer has the header band read --card-accent, so an accented card is headed with --primary.', $file)
        );
        $this->assertMatchesRegularExpression(
            '/\.card-header,h2\.card-header\{[^}]*color:var\(--card-accent-color,var\(--button-color\)\)/',
            $css,
            sprintf('"%s" no longer writes the header band in a primary button\'s ink, so an unaccented band on a pale primary loses its title.', $file)
        );
    }

    // Outline and band separator take the accent too, falling back to the neutral border, as for unaccented cards and the accordion's ".card-header"
    #[\PHPUnit\Framework\Attributes\DataProvider('stylesheetProvider')]
    public function testTheOutlineAndTheBandSeparatorTakeTheAccent(string $file): void
    {
        $css = $this->normalize($file);

        $this->assertMatchesRegularExpression(
            '/\.card\{[^}]*border:1pxsolidvar\(--card-accent,var\(--input-border-color\)\)/',
            $css,
            sprintf('"%s" leaves the card outlined in the neutral border, which cuts an accented header band out of a grey box.', $file)
        );
        $this->assertMatchesRegularExpression(
            '/\.card-header,h2\.card-header\{[^}]*border-bottom:1pxsolidvar\(--card-accent,var\(--input-border-color\)\)/',
            $css,
            sprintf('"%s" draws a grey line under the band, which cuts an accented card\'s outline in two.', $file)
        );
    }

    // Nothing paints the accent but the band and the outline: a rule across the top edge would double up on the band
    #[\PHPUnit\Framework\Attributes\DataProvider('stylesheetProvider')]
    public function testNoHueDrawsARuleOfItsOwn(string $file): void
    {
        $this->assertStringNotContainsString(
            '.card--accent-red::before',
            $this->normalize($file),
            sprintf('"%s" still draws the accent as a rule, which a card with no header would show on its own.', $file)
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('stylesheetProvider')]
    public function testTheLightHuesCarryDarkTextAndANonInvertedIcon(string $file): void
    {
        $css = $this->normalize($file);

        foreach (self::DARK_TEXT_HUES as $hue) {
            $this->assertMatchesRegularExpression(
                sprintf('/\.card--accent-%s\{[^}]*--card-accent-color:#000/', $hue),
                $css,
                sprintf('"%s" leaves the "%s" header on white text, which falls under 4.5:1 on it.', $file, $hue)
            );
            $this->assertMatchesRegularExpression(
                sprintf('/\.card--accent-%s\{[^}]*--card-accent-invert:0/', $hue),
                $css,
                sprintf('"%s" still inverts the icon of a "%s" header, whose title is dark.', $file, $hue)
            );
        }
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('stylesheetProvider')]
    public function testTheDarkHuesStateWhiteTextAndAnInvertedIcon(string $file): void
    {
        $css = $this->normalize($file);

        foreach (self::WHITE_TEXT_HUES as $hue) {
            $this->assertMatchesRegularExpression(
                sprintf('/\.card--accent-%s\{[^}]*--card-accent-color:#fff/', $hue),
                $css,
                sprintf('"%s" leaves the "%s" header on the primary\'s ink, which is dark on a site with a pale primary.', $file, $hue)
            );
            $this->assertMatchesRegularExpression(
                sprintf('/\.card--accent-%s\{[^}]*--card-accent-invert:1/', $hue),
                $css,
                sprintf('"%s" leaves the icon of a "%s" header on the primary\'s inversion, which is off on a site with a pale primary.', $file, $hue)
            );
        }
    }

    // Normalized so the same assertions hold whatever the compiler wrapped
    private function normalize(string $file): string
    {
        $css = (string) preg_replace('#/\*.*?\*/#s', '', (string) file_get_contents($this->path('public/css/' . $file)));

        return (string) preg_replace('/\s+/', '', $css);
    }

    private function path(string $relativePath): string
    {
        $path = \dirname(__DIR__, 2) . '/' . $relativePath;
        $this->assertFileExists($path, sprintf('"%s" is missing, the sass has not been compiled.', $relativePath));

        return $path;
    }
}
