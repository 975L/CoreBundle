<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Templates;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Bridge\Twig\Extension\TranslationExtension;
use Symfony\Component\Translation\Loader\XliffFileLoader;
use Symfony\Component\Translation\Translator;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

// A cell written yes or no in any language the bundle ships is drawn, the help of the field promising it
class ComparisonTableYesNoTest extends TestCase
{
    /** @return iterable<string, array{string}> */
    public static function locales(): iterable
    {
        foreach (glob(\dirname(__DIR__, 2) . '/translations/ui.*.xlf') ?: [] as $path) {
            $locale = explode('.', basename($path))[1];
            yield $locale => [$locale];
        }
    }

    #[DataProvider('locales')]
    public function testTheWordsOfTheLanguageAreDrawnAsATickAndACross(string $locale): void
    {
        $translator = new Translator($locale);
        $translator->addLoader('xlf', new XliffFileLoader());
        $translator->addResource('xlf', \dirname(__DIR__, 2) . '/translations/ui.' . $locale . '.xlf', $locale, 'ui');

        $loader = new FilesystemLoader(\dirname(__DIR__, 2) . '/templates');
        $loader->addPath(\dirname(__DIR__, 2) . '/templates', 'c975LUi');
        $twig = new Environment($loader);
        $twig->addExtension(new TranslationExtension($translator));

        $html = $twig->render('components/Comparison/Table.html.twig', [
            'columns' => [['label' => 'One'], ['label' => 'Two']],
            'rows' => [['label' => 'Row', 'cells' => $translator->trans('label.yes', [], 'ui') . ' | ' . $translator->trans('label.no', [], 'ui')]],
        ]);

        $this->assertSame(1, substr_count($html, 'comparison-table__yes'));
        $this->assertSame(1, substr_count($html, 'comparison-table__no'));
        $this->assertStringNotContainsString('comparison-table__text', $html);
    }
}
