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
use c975L\UiBundle\Entity\Translation;
use c975L\UiBundle\Registry\BlockEditUrlRegistry;
use c975L\UiBundle\Registry\BlockRegistry;
use c975L\UiBundle\Registry\InternalLinkLocalizerRegistry;
use c975L\UiBundle\Service\BlockCacheInvalidator;
use c975L\UiBundle\Service\BlockCacheTagResolver;
use c975L\UiBundle\Service\BlockRenderContext;
use c975L\UiBundle\Service\ContentTranslator;
use c975L\UiBundle\Service\CspNonceProvider;
use c975L\UiBundle\Service\MediaTranslator;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\Cache\TagAwareCacheInterface;
use Twig\Attribute\AsTwigFunction;
use Twig\Attribute\AsTwigTest;
use Twig\Environment;

use function Symfony\Component\Clock\now;

class BlockExtension
{
    // Written by the block templates, replaced by the real nonce at serve time (see applyNonce)
    private const string NONCE_MARKER = 'data-ui-nonce';

    // How many render_block() calls are currently open, a container's slots being rendered from inside its own template (see renderBlock)
    private int $renderDepth = 0;

    public function __construct(
        private readonly BlockRegistry $registry,
        private readonly Environment $twig,
        private readonly TagAwareCacheInterface $cache,
        private readonly RequestStack $requestStack,
        private readonly BlockCacheTagResolver $cacheTagResolver,
        private readonly BlockEditUrlRegistry $blockEditUrlRegistry,
        private readonly CspNonceProvider $cspNonceProvider,
        private readonly BlockRenderContext $renderContext,
        private readonly ContentTranslator $contentTranslator,
        private readonly MediaTranslator $mediaTranslator,
        // Empty on a site whose screens have no language of their own, which leaves every link exactly as it was stored
        private readonly ?InternalLinkLocalizerRegistry $linkLocalizers = null,
    ) {
    }

    // Resolved once for the whole collection (not per block) to avoid a query per block - see BlockEditUrlRegistry
    #[AsTwigFunction('block_edit_urls')]
    public function getBlockEditUrls(iterable $blocks): array
    {
        return $this->blockEditUrlRegistry->getEditUrls(is_array($blocks) ? $blocks : iterator_to_array($blocks));
    }

    // Announces a run of blocks to the translations without a query: all read at once on the first cache miss, none while all are cached
    #[AsTwigFunction('defer_block_translations')]
    public function deferBlockTranslations(iterable $blocks): void
    {
        $ids = [];
        foreach ($blocks as $block) {
            if (null !== $block->getId()) {
                $ids[] = $block->getId();
            }
        }

        $this->contentTranslator->defer(Translation::OWNER_BLOCK, $ids);
    }

    // Whether a visitor sees the block now, neither set aside nor out of its dates, used to filter every run of blocks before grouping
    #[AsTwigTest('block_shown')]
    public function isShown(Block $block): bool
    {
        return $block->isShownAt(now());
    }

    // Every path, early returns included, goes through applyNonce or the marker leaks raw; $cacheKey/$cacheTags name unpersisted blocks, $priority the likely LCP
    #[AsTwigFunction('render_block', isSafe: ['html'])]
    public function renderBlock(Block $block, ?string $cacheKey = null, array $cacheTags = [], bool $priority = false): string
    {
        // A hidden or out-of-dates block renders nothing, gated here before and outside the cache so slots and page runs are covered and nothing needs invalidating
        if (!$this->isShown($block)) {
            return '';
        }

        ++$this->renderDepth;

        try {
            $html = $this->wrapInAnimation($block, $this->wrapInCssClasses($block, $this->renderHtml($block, $cacheKey, $cacheTags, $priority)));
        } finally {
            --$this->renderDepth;
        }

        // A slot's html is cached verbatim in its container's entry, so nonce marker and links are resolved only by the outermost render, the one run every request
        return 0 === $this->renderDepth ? $this->localizeLinks($this->applyNonce($html)) : $html;
    }

    // Renders a run of blocks cached by the caller as one more level: raw html fit to store, nonce and links applied when the outermost render closes
    public function renderNested(callable $render): string
    {
        ++$this->renderDepth;

        try {
            $html = $render();
        } finally {
            --$this->renderDepth;
        }

        return 0 === $this->renderDepth ? $this->localizeLinks($this->applyNonce($html)) : $html;
    }

    // The entrance effect is applied here, not in Block.html.twig, so slots of containers get it too; it stays outside the cache as it derives from the block alone
    private function wrapInAnimation(Block $block, string $html): string
    {
        $animation = (string) $block->getAnimation();
        if ('' === $animation) {
            return $html;
        }

        // animate-scroll.js adds "hidden" on connect so nothing stays hidden if it fails to load; the wrapper is "display: contents" to leave the layout untouched
        return sprintf(
            '<div class="block-animation scroll" data-animation="%s">%s</div>',
            htmlspecialchars($animation, \ENT_QUOTES),
            $html
        );
    }

    // Site classes go on a wrapper so every kind supports them without styling bundle markup, inside the "display: contents" animation wrapper and outside the cache
    private function wrapInCssClasses(Block $block, string $html): string
    {
        $classes = $this->cssClasses($block);
        if ('' === $classes) {
            return $html;
        }

        return sprintf('<div class="%s">%s</div>', htmlspecialchars($classes, \ENT_QUOTES), $html);
    }

    // Filtered at render, not on submit, since imports also write block data (see BlockDataImporter); anything not a plain class name is dropped, not escaped
    private function cssClasses(Block $block): string
    {
        $stored = $block->getData()['cssClasses'] ?? null;
        if (!is_string($stored)) {
            return '';
        }

        $names = array_filter(
            preg_split('/\s+/', trim($stored), -1, \PREG_SPLIT_NO_EMPTY) ?: [],
            static fn (string $name): bool => 1 === preg_match('/^[A-Za-z][A-Za-z0-9_-]*$/', $name)
        );

        return implode(' ', array_unique($names));
    }

    private function renderHtml(Block $block, ?string $cacheKey, array $cacheTags, bool $priority): string
    {
        $kind = $block->getKind();

        // A slot saved without a kind, or whose kind is no longer registered, is skipped instead of throwing "Unknown block" and causing a 500
        if (null === $kind || !$this->registry->has($kind)) {
            return '';
        }

        // Unpersisted blocks have no id and would share one "block_render_0_..." key, so they are cached only when the caller hands its own key
        $key = null !== $block->getId() ? 'block_render_' . $block->getId() : $cacheKey;
        if (null === $key) {
            return $this->doRender($block, $priority);
        }

        // The position is part of the key: a block moved off the top of its page must not keep the priority it was cached with
        if ($priority) {
            $key .= '_priority';
        }

        // An editor's preview: fresh output, and none of it written where the public site would read it - see BlockRenderContext
        if ($this->renderContext->isCacheDisabled()) {
            return $this->doRender($block, $priority);
        }

        $request = $this->requestStack->getCurrentRequest();

        // Outside an http request RequestContext falls back to "http://localhost", so output is rendered but never cached, to avoid serving it to visitors
        if (null === $request) {
            return $this->doRender($block, $priority);
        }

        // Locale is part of the key: some templates (e.g. legal_model) render different content per app.request.locale, not just per Block::$data
        $locale = $request->getLocale();

        // Resolved inside the callback, not before get(), since walking a container's slot subtree hydrates from the database and would be wasted on a hit
        return $this->cache->get(
            $key . '_' . $locale,
            function (ItemInterface $item, bool &$save) use ($block, $cacheTags, $priority): string {
                // The kind's "cacheable" plus its instance's own flag and tags, container slots included; null vetoes caching, $save meaning render but store nothing
                $nextSwitch = null;
                $extraTags = $this->cacheTagResolver->resolve($block, $nextSwitch);

                // Read inside the callback too: translations of a container walk the slot subtree, and a fully cached page would otherwise pay one query per container
                $this->contentTranslator->preloadBlocks([$block]);

                if (null === $extraTags) {
                    $save = false;

                    return $this->doRender($block, $priority);
                }

                // Cached until a held slot or shared block appears or expires, forever if undated; computed before rendering so a date reached meanwhile cannot be lost
                $item->expiresAt($nextSwitch);

                // No "block_{id}" for a transient block, which has none - what reaches its entry is the tags its caller declared instead
                $own = null !== $block->getId() ? ['block_' . $block->getId()] : [];
                $item->tag([...$own, BlockCacheInvalidator::CACHE_TAG_ALL, ...$extraTags, ...$cacheTags]);

                return $this->doRender($block, $priority);
            }
        );
    }

    // Blocks needing their own <style> write a "data-ui-nonce" marker, since cached html would freeze a real nonce; substituted on hit and miss alike
    private function applyNonce(string $html): string
    {
        if (!str_contains($html, self::NONCE_MARKER)) {
            return $html;
        }

        $nonce = $this->cspNonceProvider->styleNonce();

        // Only a marker on a <style> tag is substituted, so pasted rich text cannot gain a trusted nonce; without csp, the marker and its leading space are removed
        return (string) preg_replace_callback(
            '/(<style(?:\s[^>]*?)?)\s' . self::NONCE_MARKER . '(?=[\s>])/',
            static fn (array $matches): string => '' === $nonce
                ? $matches[1]
                : $matches[1] . sprintf(' nonce="%s"', htmlspecialchars($nonce, \ENT_QUOTES)),
            $html
        );
    }

    private function doRender(Block $block, bool $priority = false): string
    {
        // Laid over the values stored in the database, never in their place: a field nobody translated keeps the text it was written in, and the block templates never hear about any of this
        $kind = (string) $block->getKind();
        $data = $block->getData();

        $data = $this->contentTranslator->translate(
            Translation::OWNER_BLOCK,
            $block->getId(),
            $data,
            // The repeated texts too - a FAQ's questions, a grid's cards - named one entry at a time off the data itself (see ContentTranslator::expand)
            ContentTranslator::expand($data, $this->registry->getTranslatable($kind), $this->registry->getTranslatableCollections($kind)),
        );

        // Media texts such as title, caption and alt live on the row, so translations are set on the entities, unmapped, and templates keep reading "media.label"
        $this->mediaTranslator->apply($block->getMedias());

        $html = $this->twig->render(
            $this->registry->getTemplate($block->getKind()),
            // "priority" only when set, read by the adapters whose picture can be the page's LCP element (blocks/Image, blocks/Video)
            ['block' => $block, 'anchor_id' => $this->buildAnchorId($data['anchor'] ?? null, $block->getId())] + ($priority ? ['priority' => true] : []) + $data
        );

        return $priority ? $this->prioritizeFirstImage($html) : $html;
    }

    // The first picture of the block opening the page is fetched first and never lazily, except svg icons; inside the cache entry, whose key carries the priority
    private function prioritizeFirstImage(string $html): string
    {
        return (string) preg_replace_callback('/<img\b(?![^>]*\bsrc="[^"]*\.svg[?"])[^>]*>/', static function (array $matches): string {
            $tag = str_replace('loading="lazy"', 'loading="eager"', $matches[0]);

            return str_contains($tag, 'fetchpriority=') ? $tag : substr_replace($tag, ' fetchpriority="high"', 4, 0);
        }, $html, 1);
    }

    // Localizes rendered links outside the cache, since targets depend on other pages' translations and the requested url (see InternalLinkLocalizerInterface)
    private function localizeLinks(string $html): string
    {
        return $this->linkLocalizers?->localize($html) ?? $html;
    }

    // Computed once here for all "Page sections" templates; the trailing block id prevents duplicate HTML ids for same kind or title on one page
    private function buildAnchorId(?string $anchor, ?int $blockId): string
    {
        return $anchor ? $anchor . '-' . $blockId : '';
    }
}
