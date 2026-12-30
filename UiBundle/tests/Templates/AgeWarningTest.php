<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Templates;

use PHPUnit\Framework\TestCase;
use Symfony\UX\TwigComponent\ComponentAttributes;
use Symfony\UX\TwigComponent\Twig\PropsTokenParser;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\Runtime\EscaperRuntime;
use Twig\TwigFunction;

// Both guards live in the component rather than in the templates calling it, so an item declaring no age, and a site leaving the setting empty, render nothing from a call neither had to wrap
class AgeWarningTest extends TestCase
{
    /** @var list<array{0: string, 1: ?string}> */
    private array $asked = [];

    public function testTheSentenceTheSiteWroteReachesAnAlert(): void
    {
        $html = $this->render('3-6', null, 'Public majeur et averti.');

        $this->assertStringContainsString('Alert:Alert', $html);
        $this->assertStringContainsString('Public majeur et averti.', $html);
    }

    // The item's own language, which is what the request's could not be: a book written in English is not read the sentence typed in French on a site that translated the setting
    public function testTheItemsLanguageIsTheOneTheSettingIsAskedIn(): void
    {
        $this->render('7-10', 'en', 'Recommended for young readers.');

        $this->assertSame([['site-age-warning', 'en']], $this->asked);
    }

    // A catalog of children's books installs the very same bundle: an item declaring no age asks for no sentence at all
    public function testNothingIsRenderedWithoutAnAge(): void
    {
        $this->assertSame('', trim($this->render(null, null, 'Public majeur et averti.')));
        $this->assertSame('', trim($this->render('', null, 'Public majeur et averti.')));
        $this->assertSame([], $this->asked);
    }

    // The attribute-less <twig:c975LUi:Alert:AgeWarning/> used by BookBundle and ShopBundle must keep showing the site's sentence
    public function testTheCallWithNoAgeAtAllStillReadsTheSentence(): void
    {
        $html = $this->render(null, null, 'Public majeur et averti.', omitAge: true);

        $this->assertStringContainsString('Public majeur et averti.', $html);
        $this->assertSame([['site-age-warning', null]], $this->asked);
    }

    // What every site but the few stating an age restriction gets: the setting ships empty, and an item carrying an age still renders nothing
    public function testNothingIsRenderedWhenTheSiteWroteNone(): void
    {
        $this->assertSame('', trim($this->render('3-6', null, null)));
        $this->assertSame('', trim($this->render('3-6', null, '')));
    }

    // Provides the bare environment pieces: "props", "attributes" and config(); nested <twig:...> stays text, which the first test relies on
    private function render(?string $age, ?string $locale, ?string $sentence, bool $omitAge = false): string
    {
        $this->asked = [];
        $twig = new Environment(new FilesystemLoader(dirname(__DIR__, 2) . '/templates'));
        $twig->addTokenParser(new PropsTokenParser());
        $twig->addFunction(new TwigFunction('config', function (string $slug, ?string $locale = null) use ($sentence): ?string {
            $this->asked[] = [$slug, $locale];

            return 'site-age-warning' === $slug ? $sentence : null;
        }));
        // What TwigEnvironmentConfigurator does in the application: without it the rendered attributes come back escaped, quotes included
        $twig->getRuntime(EscaperRuntime::class)->addSafeClass(ComponentAttributes::class, ['html']);

        $context = [
            'locale' => $locale,
            'attributes' => new ComponentAttributes([], $twig->getRuntime(EscaperRuntime::class)),
        ];

        // An unwritten attribute is absent from context while an empty one is '', and the component tells them apart
        if (!$omitAge) {
            $context['age'] = $age;
        }

        return $twig->render('components/Alert/AgeWarning.html.twig', $context);
    }
}
