<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Registry;

use c975L\UiBundle\Contract\CollectionSourceProviderInterface;
use c975L\UiBundle\Model\CollectionItem;

class CollectionSourceRegistry
{
    /** @var CollectionSourceProviderInterface[] */
    private array $providers = [];
    private ?array $sources = null;

    // Only stores the provider, as calling getSources() here would run DB queries on every request building the registry
    public function addProvider(CollectionSourceProviderInterface $provider): void
    {
        $this->providers[] = $provider;
    }

    // Merges every provider's sources on first actual use, then memoizes for the rest of the request
    private function sources(): array
    {
        if (null === $this->sources) {
            $this->sources = [];
            foreach ($this->providers as $provider) {
                $this->sources = array_merge($this->sources, $provider->getSources());
            }
        }

        return $this->sources;
    }

    public function has(string $source): bool
    {
        return isset($this->sources()[$source]);
    }

    // source key => translated-ready label, for the "source" ChoiceType in CollectionType
    public function choices(): array
    {
        $choices = [];
        foreach ($this->sources() as $key => $source) {
            $label = $source['label'];
            // Disambiguates duplicate provider labels, else one source would silently hide the other
            if (isset($choices[$label])) {
                $label .= ' (' . $key . ')';
            }
            $choices[$label] = $key;
        }

        return $choices;
    }

    // Item count without building items, null when the source declares no "count"
    public function count(string $source): ?int
    {
        $count = $this->sources()[$source]['count'] ?? null;

        return null === $count ? null : $count();
    }

    // Cache tags of the source's items, empty meaning rendered live; @return string[]
    public function cacheTags(string $source): array
    {
        return $this->sources()[$source]['cacheTags'] ?? [];
    }

    // The template this source's items are drawn by, null when it declared none - which is every source that is content with the built-in card, see CollectionSourceProviderInterface
    public function itemTemplate(string $source): ?string
    {
        return $this->sources()[$source]['itemTemplate'] ?? null;
    }

    // @return CollectionItem[]
    public function items(string $source, ?int $limit): array
    {
        $sources = $this->sources();
        if (!isset($sources[$source])) {
            return [];
        }

        return ($sources[$source]['items'])($limit);
    }

    // No "detail" or unknown slug gives no view and a 404; @return array<string, mixed>|null template variables, not HTML
    public function detail(string $source, string $slug): ?array
    {
        $sources = $this->sources();

        return isset($sources[$source]['detail']) ? ($sources[$source]['detail'])($slug) : null;
    }
}
