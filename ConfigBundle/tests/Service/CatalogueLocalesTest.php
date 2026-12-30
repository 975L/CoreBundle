<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Service;

use c975L\ConfigBundle\Service\CatalogueLocales;
use c975L\ConfigBundle\Service\SiteLocales;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Translation\Loader\ArrayLoader;
use Symfony\Component\Translation\Translator;
use Symfony\Contracts\Translation\TranslatorInterface;

class CatalogueLocalesTest extends TestCase
{
    // The site offers German, the domain has no German file: seeding it would write French sentences on a German row
    public function testALanguageWithoutACatalogueIsLeftOut(): void
    {
        $this->assertSame(['fr', 'en'], $this->locales(['fr', 'en', 'de'], ['fr' => 'catalog', 'en' => 'catalog'])->shipping('catalog'));
    }

    // Adding the file is all it takes
    public function testALanguageIsOfferedOnceItsCatalogueIsShipped(): void
    {
        $this->assertSame(['fr', 'de'], $this->locales(['fr', 'de'], ['fr' => 'catalog', 'de' => 'catalog'])->shipping('catalog'));
    }

    // A catalogue of another domain says nothing of this one
    public function testEachDomainIsReadOnItsOwn(): void
    {
        $this->assertSame(['fr'], $this->locales(['fr', 'en'], ['fr' => 'catalog', 'en' => 'other'])->shipping('catalog'));
    }

    // The sentences of an ICU catalogue are read under the domain's plain name
    public function testAnIcuCatalogueCounts(): void
    {
        $this->assertSame(['fr', 'en'], $this->locales(['fr', 'en'], ['fr' => 'catalog', 'en' => 'catalog+intl-icu'])->shipping('catalog'));
    }

    // A language shipped but not offered by the site is not seeded
    public function testALanguageTheSiteDoesNotOfferIsLeftOut(): void
    {
        $this->assertSame(['fr'], $this->locales(['fr'], ['fr' => 'catalog', 'es' => 'catalog'])->shipping('catalog'));
    }

    // The default language's row is seeded from English, which must be there even when the site does not offer it
    public function testEnglishStandsInForADefaultLanguageWithoutACatalogue(): void
    {
        $this->assertSame(['en', 'es'], $this->locales(['fr', 'es'], ['en' => 'catalog', 'es' => 'catalog'])->shipping('catalog'));
        $this->assertSame(['en', 'es'], $this->locales(['fr', 'es', 'en'], ['en' => 'catalog', 'es' => 'catalog'])->shipping('catalog'));
    }

    // Canadian French reads the French sentences, German is still left out
    public function testARegionalLanguageCountsOnceItsParentIsShipped(): void
    {
        $this->assertSame(['fr', 'fr_CA'], $this->locales(['fr', 'fr_CA', 'de_AT'], ['fr' => 'catalog'])->shipping('catalog'));
    }

    // An e-mail declared in no language could not be sent at all
    public function testTheDefaultLanguageAnswersWhenNoneIsShipped(): void
    {
        $this->assertSame(['fr'], $this->locales(['fr', 'en'], [])->shipping('catalog'));
    }

    public function testATranslatorWithoutCataloguesAnswersTheDefaultLanguage(): void
    {
        $this->assertSame(['fr'], new CatalogueLocales($this->createStub(TranslatorInterface::class), new SiteLocales(['fr', 'en'], 'fr'))->shipping('catalog'));
    }

    /**
     * @param list<string>          $enabledLocales
     * @param array<string, string> $domains        locale => the domain it ships
     */
    private function locales(array $enabledLocales, array $domains): CatalogueLocales
    {
        $translator = new Translator('fr');
        $translator->setFallbackLocales(['fr']);
        $translator->addLoader('array', new ArrayLoader());
        foreach ($domains as $locale => $domain) {
            $translator->addResource('array', ['label.item' => 'item-1'], $locale, $domain);
        }

        return new CatalogueLocales($translator, new SiteLocales($enabledLocales, 'fr'));
    }
}
