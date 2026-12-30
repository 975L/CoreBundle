<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Twig;

use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\UiBundle\Contract\HasBlocksInterface;
use c975L\UiBundle\Repository\BlockRepository;
use c975L\UiBundle\Service\BlockCacheInvalidator;
use c975L\UiBundle\Service\BlockCacheTagResolver;
use c975L\UiBundle\Service\BlockRenderContext;
use c975L\UiBundle\Service\ContentTranslator;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\Cache\TagAwareCacheInterface;
use Twig\Attribute\AsTwigFunction;
use Twig\Environment;

use function Symfony\Component\Clock\now;

// One cache entry for an owner's whole run of blocks, so a hit loads only the owner; tagged with block tags and ownerTag(), cleared by OwnedBlocksCacheListener
class OwnedBlocksExtension
{
    public function __construct(
        private readonly BlockExtension $blockExtension,
        private readonly BlockCacheTagResolver $cacheTagResolver,
        private readonly BlockRepository $blockRepository,
        private readonly ContentTranslator $contentTranslator,
        private readonly BlockRenderContext $renderContext,
        private readonly TagAwareCacheInterface $cache,
        private readonly RequestStack $requestStack,
        private readonly ConfigServiceInterface $configService,
        private readonly Environment $twig,
        private readonly ?Security $security = null,
    ) {
    }

    // The owner's own tag, the one a block added, removed or moved reaches - named after its class and its id, so any HasBlocksInterface entity has one without declaring it
    public static function ownerTag(HasBlocksInterface $owner): string
    {
        $id = method_exists($owner, 'getId') ? $owner->getId() : null;

        return 'owned_blocks_' . strtolower(new \ReflectionClass($owner)->getShortName()) . '_' . $id;
    }

    // Rendered live for an editor, whose run carries the edit overlay and its urls, in a preview, and outside any request - the same cases BlockExtension::renderHtml() stores nothing for
    #[AsTwigFunction('render_owned_blocks', isSafe: ['html'])]
    public function renderOwnedBlocks(HasBlocksInterface $owner): string
    {
        $ownerTag = self::ownerTag($owner);
        $request = $this->requestStack->getCurrentRequest();
        if (null === $request || $this->renderContext->isCacheDisabled() || $this->isEditor()) {
            $this->preload($owner);

            return $this->render($owner);
        }

        return $this->blockExtension->renderNested(fn (): string => $this->cache->get(
            $ownerTag . '_' . $request->getLocale(),
            function (ItemInterface $item, bool &$save) use ($owner, $ownerTag): string {
                $this->preload($owner);

                // Until a block of the run appears or goes, forever when none is dated, computed before rendering as BlockExtension::renderHtml() does
                $nextSwitch = null;
                $tags = $this->tags($owner, $ownerTag, $nextSwitch);
                if (null === $tags) {
                    $save = false;
                } else {
                    $item->expiresAt($nextSwitch);
                    $item->tag($tags);
                }

                return $this->render($owner);
            }
        ));
    }

    // Collects block tags, null if any refuses caching (form CSRF), falling back to per-block entries; $nextSwitch gets the earliest upcoming block date
    /** @return string[]|null */
    private function tags(HasBlocksInterface $owner, string $ownerTag, ?\DateTimeImmutable &$nextSwitch): ?array
    {
        $tags = [$ownerTag, BlockCacheInvalidator::CACHE_TAG_ALL];
        $now = now();

        foreach ($owner->getBlocks() as $block) {
            if (!$block->isShownAt($now)) {
                $tags[] = 'block_' . $block->getId();
                $nextSwitch = BlockCacheTagResolver::earliest($nextSwitch, $block->nextSwitchAfter($now));

                continue;
            }

            $extra = $this->cacheTagResolver->resolve($block, $nextSwitch);
            if (null === $extra) {
                return null;
            }

            $tags = [...$tags, 'block_' . $block->getId(), ...$extra];
        }

        return array_values(array_unique($tags));
    }

    // Loads the whole tree, medias and translations in a few queries, here rather than in the run's template, so cached runs cost nothing
    private function preload(HasBlocksInterface $owner): void
    {
        $this->blockRepository->preloadTree($owner->getBlocks());
        $this->contentTranslator->preloadBlocks($owner->getBlocks());
    }

    private function render(HasBlocksInterface $owner): string
    {
        return $this->twig->render('@c975LUi/components/Blocks/_owned.html.twig', ['blocks' => $owner->getBlocks()]);
    }

    private function isEditor(): bool
    {
        $role = (string) $this->configService->get('site-role-editor');

        return null !== $this->security && '' !== $role && $this->security->isGranted($role);
    }
}
