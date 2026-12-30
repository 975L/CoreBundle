<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Twig;

use c975L\UiBundle\Entity\Block;
use c975L\UiBundle\Model\CollectionItem;
use c975L\UiBundle\Registry\CollectionSourceRegistry;
use c975L\UiBundle\Service\BlockCacheInvalidator;
use c975L\UiBundle\Service\BlockRenderContext;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\Cache\TagAwareCacheInterface;
use Twig\Extension\RuntimeExtensionInterface;

// CollectionExtension's dependencies, split out so Twig builds them and the CollectionSourceRegistry query only on first collection_render_items() call
class CollectionRuntime implements RuntimeExtensionInterface
{
    public function __construct(
        private readonly CollectionSourceRegistry $sourceRegistry,
        private readonly BlockExtension $blockExtension,
        private readonly RequestStack $requestStack,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly TagAwareCacheInterface $cache,
        private readonly BlockRenderContext $renderContext,
    ) {
    }

    // Renders each item as an unpersisted "collection_item" Block through render_block(); returns string[] of html, "$level" being the item title heading
    public function renderItems(string $source, ?int $limit, ?string $detailPage, ?string $variant = null, ?string $order = null, ?string $level = null): array
    {
        if ('random' === $order) {
            return $this->renderRandomItems($source, $limit, $detailPage, $variant, $level);
        }

        $rendered = [];

        foreach ($this->sourceRegistry->items($source, $limit) as $item) {
            $rendered[] = $this->renderItem($source, $item, $detailPage, $variant, $level);
        }

        return $rendered;
    }

    // Random order renders the whole source once, cached under its tags, then draws on every render; the key holds page, variant, heading and language; @return string[]
    private function renderRandomItems(string $source, ?int $limit, ?string $detailPage, ?string $variant, ?string $level): array
    {
        $cacheTags = $this->sourceRegistry->cacheTags($source);
        $request = $this->requestStack->getCurrentRequest();
        $render = fn (): array => array_map(fn (CollectionItem $item): string => $this->renderItem($source, $item, $detailPage, $variant, $level), $this->sourceRegistry->items($source, null));

        // Same cases as BlockExtension::renderHtml(): a source that cannot say when it changes, an editor's preview, and a render outside any request
        if ([] === $cacheTags || null === $request || $this->renderContext->isCacheDisabled()) {
            $rendered = $render();
        } else {
            $key = 'collection_random_' . hash('xxh128', implode("\0", [
                $source, (string) $detailPage, (string) $variant, (string) $level, $request->getLocale(),
                (string) $request->attributes->get('_route'), (string) $request->attributes->get('page'),
            ]));
            $rendered = $this->cache->get($key, function (ItemInterface $item) use ($cacheTags, $render): array {
                // The source's own tags, plus the one the "empty the blocks cache" tile and a deployment clear
                $item->tag([...$cacheTags, BlockCacheInvalidator::CACHE_TAG_ALL]);

                return $render();
            });
        }

        shuffle($rendered);

        return null === $limit ? $rendered : array_slice($rendered, 0, $limit);
    }

    // Renders one item, picked by "first", "last" or slug, for the "collection_entry" block; empty string when nothing matches
    public function renderEntry(string $source, ?string $pick, ?string $slug, ?string $detailPage = null, ?string $variant = null): string
    {
        // "first" only ever needs the head of the source, where the two others have to see the whole of it
        $items = $this->sourceRegistry->items($source, 'first' === $pick ? 1 : null);
        if ([] === $items) {
            return '';
        }

        $item = match ($pick) {
            'slug' => array_find($items, static fn (CollectionItem $candidate): bool => $candidate->slug === $slug),
            'last' => $items[array_key_last($items)],
            default => $items[array_key_first($items)],
        };

        return null === $item ? '' : $this->renderItem($source, $item, $detailPage, $variant);
    }

    // Either the source's own template - a card of its own that this bundle's never draws, see CollectionSourceProviderInterface - or the "collection_item" Block every source has always been rendered by
    private function renderItem(string $source, CollectionItem $item, ?string $detailPage, ?string $variant, ?string $level = null): string
    {
        $detailUrl = $this->buildDetailUrl($detailPage, $item->slug);

        // The source's extra data goes first so its "detailUrl" or "variant" cannot override computed keys and unlink the item or switch its template
        $data = [
            ...$item->data,
            'title' => $item->title,
            'content' => $item->description,
            'url' => $item->url,
            'imageUrl' => $item->imageUrl,
            'buttonLabel' => $item->buttonLabel,
            'buttonIcon' => $item->buttonIcon,
            'detailUrl' => $detailUrl,
            'variant' => $variant,
        ];

        // Added and not defaulted: a source handing back a "level" of its own in $item->data keeps it where the block asked for none
        if (null !== $level && '' !== $level) {
            $data['level'] = $level;
        }

        // The source's own template replaces the built-in card inside CollectionItem.html.twig, so the entry cache applies and only html is stored, never the entity
        $template = $this->sourceRegistry->itemTemplate($source);
        if (null !== $template) {
            $data['itemTemplate'] = $template;
        }

        $cacheTags = $this->sourceRegistry->cacheTags($source);

        return $this->blockExtension->renderBlock(
            new Block()->setKind('collection_item')->setData($data),
            $this->itemCacheKey($source, $item->slug ?? $this->itemId($item), $variant, $detailUrl, $level, $cacheTags, $template),
            $cacheTags
        );
    }

    // What names an item with no slug - a review, which has no page of its own - so it can still have its entry
    private function itemId(CollectionItem $item): ?string
    {
        $id = $item->data['id'] ?? null;

        return \is_int($id) || \is_string($id) ? 'id:' . $id : null;
    }

    // Cached per item, keyed on source, slug, variant, detail url and heading level; rendered live without $cacheTags or slug; @param string[] $cacheTags
    private function itemCacheKey(string $source, ?string $slug, ?string $variant, ?string $detailUrl, ?string $level, array $cacheTags, ?string $template = null): ?string
    {
        if ([] === $cacheTags || null === $slug) {
            return null;
        }

        // Hashed rather than assembled: a source key, a slug or a detail url all hold characters a cache key reserves ("/", ":", "@"), and the pool refuses the whole entry over one of them
        return 'collection_item_' . hash('xxh128', implode("\0", [$source, $slug, (string) $variant, (string) $detailUrl, (string) $level, (string) $template]));
    }

    // Links to /pages/{currentPage}/{itemSlug} only with a detailPage and item slug, else no link; uses "page_preview" when the parent page is previewed
    private function buildDetailUrl(?string $detailPage, ?string $itemSlug): ?string
    {
        if (null === $detailPage || null === $itemSlug) {
            return null;
        }

        $request = $this->requestStack->getCurrentRequest();
        $currentPage = $request?->attributes->get('page');
        if (null === $currentPage) {
            return null;
        }

        $route = 'page_preview' === $request->attributes->get('_route') ? 'page_preview' : 'page_display';

        return $this->urlGenerator->generate($route, ['page' => rtrim($currentPage, '/') . '/' . $itemSlug]);
    }
}
