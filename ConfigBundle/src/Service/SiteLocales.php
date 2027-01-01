<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Intl\Locales;

// The site's languages from "framework.enabled_locales", the one source for them; a site declaring none gets its default locale alone
class SiteLocales
{
    // Read once per request: LocaleListener asks on every front request, and the answer cannot change mid-request
    private ?array $all = null;

    /**
     * @param list<string> $enabledLocales
     */
    public function __construct(
        #[Autowire(param: 'kernel.enabled_locales')]
        private readonly array $enabledLocales,
        #[Autowire(param: 'kernel.default_locale')]
        private readonly string $defaultLocale,
    ) {
    }

    // Every language the site offers, the one it is written in first.
    /** @return list<string> */
    public function all(): array
    {
        if (null !== $this->all) {
            return $this->all;
        }

        $declared = $this->declared();

        // The default locale is what every untranslated value already is, so it belongs to the list whether or not the config names it
        $locales = array_values(array_unique([$this->defaultLocale, ...$declared]));

        return $this->all = $locales;
    }

    // The languages a translation may be written in: every language offered but the default, which is the text itself.
    /** @return list<string> */
    public function translatable(): array
    {
        return array_values(array_filter($this->all(), fn (string $locale) => $locale !== $this->defaultLocale));
    }

    // Nothing to translate, and no language to choose from, on a site offering a single one
    public function isMultilingual(): bool
    {
        return \count($this->all()) > 1;
    }

    public function getDefaultLocale(): string
    {
        return $this->defaultLocale;
    }

    // The browser's language among the site's, English for any other, the default for a visitor announcing none, as crawlers do
    public function preferred(Request $request): string
    {
        if ([] === array_diff($request->getLanguages(), ['*'])) {
            return $this->defaultLocale;
        }

        $locales = $this->all();
        // Norwegian browsers send "nb" or "nn", which "no" answers for
        $norwegian = \in_array('no', $locales, true) ? array_diff(['nb', 'nn'], $locales) : [];
        // Symfony answers the first of the list when none matches
        $fallback = \in_array('en', $locales, true) ? ['en'] : [];
        $language = (string) $request->getPreferredLanguage([...$fallback, ...$locales, ...$norwegian]);

        return \in_array($language, $norwegian, true) ? 'no' : $language;
    }

    // Declared locales minus those unknown to Intl, since a typo would 500 every back office page through EasyAdmin's Locale::new()
    /** @return list<string> */
    private function declared(): array
    {
        return array_values(array_filter($this->enabledLocales, Locales::exists(...)));
    }
}
