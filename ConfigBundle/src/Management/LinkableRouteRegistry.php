<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Management;

use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\Cache\TagAwareCacheInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

// Merges the routes contributed by every LinkableRouteProviderInterface (see readme)
class LinkableRouteRegistry
{
    private ?array $routes = null;

    // The tags each entry is cached under, null for an entry whose provider declares none (see LinkableRouteCacheTagsInterface)
    /** @var array<string, string[]|null> */
    private array $cacheTags = [];

    // @param iterable<LinkableRouteProviderInterface> $providers
    public function __construct(
        private readonly iterable $providers,
        private readonly TranslatorInterface $translator,
        private readonly ?TagAwareCacheInterface $cache = null,
    ) {
    }

    // The tags a menu item pointing at this entry can be cached under, null when its provider cannot say when it changes
    /** @return string[]|null */
    public function cacheTags(string $key): ?array
    {
        $this->routes();

        return $this->cacheTags[$key] ?? null;
    }

    public function has(string $key): bool
    {
        return isset($this->routes()[$key]);
    }

    public function get(string $key): ?array
    {
        return $this->routes()[$key] ?? null;
    }

    public function all(): array
    {
        return $this->routes();
    }

    // Entry label read in one place, literal for database rows with 'translation_domain' false, else a key
    public function label(string $key): string
    {
        $entry = $this->get($key);
        if (null === $entry) {
            return '';
        }

        return false === $entry['translation_domain'] ? $entry['label'] : $this->translator->trans($entry['label'], [], $entry['translation_domain']);
    }

    // Label in the target select, describing database rows while the navbar keeps the bare title
    public function pickerLabel(string $key): string
    {
        return $this->get($key)['picker_label'] ?? $this->label($key);
    }

    // Resolved on first read, since providers query the database and MenuExtension holds this on every page
    private function routes(): array
    {
        if (null !== $this->routes) {
            return $this->routes;
        }

        // Merged by hand since array_merge() would renumber integer keys stored by menu items, last provider winning
        $this->routes = [];
        foreach ($this->providers as $provider) {
            $tags = $provider instanceof LinkableRouteCacheTagsInterface ? $provider->getLinkableRouteCacheTags() : null;

            foreach ($this->entries($provider, $tags) as $key => $entry) {
                $this->cacheTags[$key] = $tags;
                // Fills defaults once, "locales" null meaning the provider did not say, not every language
                $this->routes[$key] = $entry + ['route' => $key, 'params' => [], 'translation_domain' => false, 'locales' => null];
            }
        }

        return $this->routes;
    }

    // A provider declaring its tags is read through the cache, in the language being read - its labels may be the rows' own translated names; the others live, as they always were
    /**
     * @param string[]|null $tags
     *
     * @return array<string, array<string, mixed>>
     */
    private function entries(LinkableRouteProviderInterface $provider, ?array $tags): array
    {
        if (null === $tags || null === $this->cache) {
            return $provider->getLinkableRoutes();
        }

        $key = 'linkable_routes_' . hash('xxh128', $provider::class . "\0" . $this->translator->getLocale());

        return $this->cache->get($key, static function (ItemInterface $item) use ($provider, $tags): array {
            $item->expiresAfter(null);
            $item->tag($tags);

            return $provider->getLinkableRoutes();
        });
    }
}
