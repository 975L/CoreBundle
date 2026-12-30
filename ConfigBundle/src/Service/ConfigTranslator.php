<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Service;

use c975L\ConfigBundle\Entity\Config;
use c975L\ConfigBundle\Repository\ConfigRepository;
use c975L\UiBundle\Contract\TranslatableTextProviderInterface;
use c975L\UiBundle\Service\ContentTranslator;

// A setting's translation for another language, like page titles (see ECOSYSTEM.md §26); the typed Config::$value stays as the msgid
class ConfigTranslator implements TranslatableTextProviderInterface
{
    // The name this bundle stores its translations under, as SiteBundle names its pages "site_page": Ui holds the table and knows nothing of a Config
    public const string OWNER = 'site_config';

    // The one field of a setting a language can change - its value. Everything else about it (its slug, its group, its kind) is the same in every language
    public const string FIELD = 'value';

    // The kinds a sentence can be written in: a boolean, a number, a date, a font or a value picked from a fixed list says the same thing in every language, and a json holds a structure rather than words
    public const array KINDS = [Config::TYPE_TEXT, Config::TYPE_TEXTAREA, Config::TYPE_HTML];

    // Settings that may be translated, named one by one: only worded ones whose renderer resolves the locale, not those read by ConfigService::get()
    public const array TRANSLATABLE = ['site-age-warning', 'site-owner', 'site-producer', 'site-hosting-provider', 'site-consumer-mediator'];

    // The slug => id map, read once for the request: the values are handed around by slug (see ConfigService), and the translation table names its owner by id
    private ?array $ids = null;

    public function __construct(
        private readonly ContentTranslator $contentTranslator,
        private readonly ConfigRepository $configRepository,
    ) {
    }

    public function isActive(): bool
    {
        return $this->contentTranslator->isActive();
    }

    /**
     * @return list<string>
     */
    public function getTranslatableLocales(): array
    {
        return $this->contentTranslator->getTranslatableLocales();
    }

    // Whether a setting can be translated: needs several languages, a per-locale renderer and words; sensitive ones are excluded to avoid re-encryption
    public function translates(Config $config): bool
    {
        return $this->isActive()
            && true !== $config->getIsSensitive()
            && \in_array((string) $config->getSlug(), self::TRANSLATABLE, true)
            && \in_array((string) $config->getKind(), self::KINDS, true);
    }

    // The value in the given language, else the typed one, merged so an untranslated setting never renders empty
    public function value(string $slug, mixed $value, ?string $locale = null): mixed
    {
        // Everything the layer never covers is handed straight back, the id below being a query this must not cost on a site with one language
        if (!\is_string($value) || '' === $value || !$this->isActive()) {
            return $value;
        }

        $id = $this->idFor($slug, $locale);
        if (null === $id) {
            return $value;
        }

        return $this->contentTranslator->translate(self::OWNER, $id, [self::FIELD => $value], [self::FIELD], $locale)[self::FIELD];
    }

    // The settings written in words, handed to "c975l:translate:content" like a page's texts
    public function getTranslatableTexts(): iterable
    {
        $rows = [];

        foreach (self::TRANSLATABLE as $slug) {
            $config = $this->configRepository->findOneBySlug($slug);
            $id = $config?->getId();
            $value = $config?->getValue();

            if (null !== $id && $this->translates($config) && \is_string($value) && '' !== trim($value)) {
                $rows[] = ['owner' => self::OWNER, 'ownerId' => $id, 'field' => self::FIELD, 'source' => $value, 'label' => 'Config ' . $slug];
            }
        }

        return $rows;
    }

    // What the language screen offers: what that language already says, or the typed text between brackets where it says nothing yet
    public function promptValue(Config $config, string $locale): ?string
    {
        $id = $config->getId();
        $written = null !== $id ? ($this->contentTranslator->values(self::OWNER, $id, $locale)[self::FIELD] ?? null) : null;

        return null !== $written && '' !== $written ? $written : ContentTranslator::prompt($config->getValue());
    }

    // Hands what the language screen wrote over to be stored on the flush that saves the setting, the bracketed source counting as nothing written
    public function stage(Config $config, string $locale, ?string $value): void
    {
        $id = $config->getId();
        if (null === $id) {
            return;
        }

        $this->contentTranslator->stage(self::OWNER, $id, $locale, [
            self::FIELD => ContentTranslator::untouched($value, $config->getValue()) ? null : $value,
        ]);
    }

    // Reads the whole map and its translations ahead of the first slug, to avoid one query per setting read
    private function idFor(string $slug, ?string $locale = null): ?int
    {
        $this->ids ??= $this->configRepository->idsBySlug();
        $this->contentTranslator->preload(self::OWNER, array_values($this->ids), $locale);

        return $this->ids[$slug] ?? null;
    }
}
