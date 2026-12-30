<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Service;

use Symfony\Component\Translation\TranslatorBagInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

// Reads the shipped languages from the catalogues themselves, so adding a language to a domain is adding its file
class CatalogueLocales implements CatalogueLocalesInterface
{
    public function __construct(
        private readonly TranslatorInterface $translator,
        private readonly SiteLocales $siteLocales,
    ) {
    }

    // English comes first when the default language is not shipped, FormSeeder writing that language's row from it
    public function shipping(string $domain): array
    {
        $default = $this->siteLocales->getDefaultLocale();
        $translator = $this->translator;
        if (!$translator instanceof TranslatorBagInterface) {
            return [$default];
        }

        $locales = $this->siteLocales->all();
        if (!$this->isShipped($translator, $default, $domain)) {
            $locales = array_unique(['en', ...$locales]);
        }

        return array_values(array_filter($locales, fn (string $locale): bool => $this->isShipped($translator, $locale, $domain))) ?: [$default];
    }

    // A regional language reads its parent's sentences (fr_CA those of fr); all() leaves the fallback catalogue out, unlike has() and get()
    private function isShipped(TranslatorBagInterface $translator, string $locale, string $domain): bool
    {
        return [] !== $translator->getCatalogue($locale)->all($domain)
            || [] !== $translator->getCatalogue(explode('_', $locale)[0])->all($domain);
    }
}
