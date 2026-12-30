<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Service;

use c975L\ConfigBundle\Service\SiteLocales;
use c975L\UiBundle\Contract\TranslatedRowInterface;

// Translations of a bundle's row, one row per language, owner type and fields set by the subclass
abstract class AbstractRowTranslator
{
    public function __construct(
        private readonly ContentTranslator $contentTranslator,
        private readonly SiteLocales $siteLocales,
    ) {
    }

    // Nothing to translate on a site declaring a single language
    public function isActive(): bool
    {
        return $this->contentTranslator->isActive();
    }

    // The languages a row may be written in besides the one it was written in
    /** @return list<string> */
    public function getTranslatableLocales(): array
    {
        return $this->contentTranslator->getTranslatableLocales();
    }

    // Lays translations over rows for this render only, not on postLoad, so the back office shows originals
    /** @param iterable<TranslatedRowInterface> $rows */
    public function apply(iterable $rows, ?string $locale = null): void
    {
        // Tested before the collection is touched: on a single-language site the proxy behind it is never initialised, and a listing costs no query at all here
        if (!$this->contentTranslator->isActive()) {
            return;
        }

        $rows = $rows instanceof \Traversable ? iterator_to_array($rows) : $rows;

        if ([] === $rows) {
            return;
        }

        $this->preload($rows, $locale);

        foreach ($rows as $row) {
            $id = $row->getId();
            if (null === $id) {
                continue;
            }

            // Returns only translated fields, missing ones absent so getters fall back to the original text
            $row->setTranslated($this->contentTranslator->translate($this->owner($row), $id, [], $this->fields($row), $locale));
        }
    }

    // Reads ahead every language of a whole set of rows, so asking translatedLocales() of each of them costs one query per language rather than one per row
    /** @param iterable<TranslatedRowInterface> $rows */
    public function preloadEveryLanguage(iterable $rows): void
    {
        foreach ($this->getTranslatableLocales() as $locale) {
            $this->preload($rows, $locale);
        }
    }

    // Reads ahead a whole set of rows, so a listing of a dozen of them costs one query rather than a dozen
    /** @param iterable<TranslatedRowInterface> $rows */
    public function preload(iterable $rows, ?string $locale = null): void
    {
        if (!$this->contentTranslator->isActive()) {
            return;
        }

        // Grouped by kind: each is one query of its own, two entities being two owner types
        $ids = [];
        foreach ($rows as $row) {
            $id = $row->getId();
            if (null !== $id) {
                $ids[$this->owner($row)][] = $id;
            }
        }

        foreach ($ids as $owner => $ownerIds) {
            $this->contentTranslator->preload($owner, $ownerIds, $locale);
        }
    }

    // Languages the row exists in, its own included, counted only when its name is translated
    /** @return list<string> */
    public function translatedLocales(TranslatedRowInterface $row): array
    {
        $id = $row->getId();
        $locales = [$this->siteLocales->getDefaultLocale()];
        if (null === $id) {
            return $locales;
        }

        $name = $this->fields($row)[0];

        foreach ($this->getTranslatableLocales() as $locale) {
            $written = $this->contentTranslator->values($this->owner($row), $id, $locale)[$name] ?? null;
            if (null !== $written && '' !== $written) {
                $locales[] = $locale;
            }
        }

        return $locales;
    }

    // Every language this row has been given, for the screen that writes them
    /** @return array<string, array<string, string|null>> locale => field => value */
    public function all(TranslatedRowInterface $row): array
    {
        $id = $row->getId();

        return null === $id ? [] : $this->contentTranslator->all($this->owner($row), $id);
    }

    // What a language screen offers for each translatable text: what that language already says, or the source text between brackets where it says nothing yet
    /** @return array<string, string|null> field => value */
    public function promptValues(TranslatedRowInterface $row, string $locale): array
    {
        $written = $this->all($row)[$locale] ?? [];

        $values = [];
        foreach ($this->fields($row) as $field) {
            $translated = $written[$field] ?? null;
            $values[$field] = null !== $translated && '' !== $translated
                ? $translated
                : ContentTranslator::prompt($row->getUntranslated($field));
        }

        return $values;
    }

    // Hands what a language screen wrote over to be stored on the flush that saves the row, a field left holding the bracketed source counting as nothing written (see ContentTranslator::stage)
    /** @param array<string, string|null> $values field => value */
    public function stage(TranslatedRowInterface $row, string $locale, array $values): void
    {
        $id = $row->getId();
        if (null === $id) {
            return;
        }

        $staged = [];
        foreach ($this->fields($row) as $field) {
            if (!array_key_exists($field, $values)) {
                continue;
            }

            $staged[$field] = ContentTranslator::untouched($values[$field], $row->getUntranslated($field)) ? null : $values[$field];
        }

        if ([] !== $staged) {
            $this->contentTranslator->stage($this->owner($row), $id, $locale, $staged);
        }
    }

    // Writes a translation straight away rather than staging it - what a seeder or a bulk pass does, having no form to wait for
    /** @param array<string, string|null> $values field => value */
    public function store(TranslatedRowInterface $row, string $locale, array $values): void
    {
        $id = $row->getId();
        if (null !== $id) {
            $this->contentTranslator->store($this->owner($row), $id, $locale, $values);
        }
    }

    // The owner type the translations of this row are stored under
    abstract public function owner(TranslatedRowInterface $row): string;

    // The fields of this row a translation may cover, the first being the name that makes it exist in a language
    /** @return list<string> */
    abstract public function fields(TranslatedRowInterface $row): array;
}
