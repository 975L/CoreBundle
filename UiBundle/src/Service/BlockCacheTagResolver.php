<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Service;

use c975L\UiBundle\Entity\Block;
use c975L\UiBundle\Entity\SharedBlock;
use c975L\UiBundle\Registry\BlockCacheTagRegistry;
use c975L\UiBundle\Registry\BlockRegistry;
use c975L\UiBundle\Repository\SharedBlockRepository;
use c975L\UiBundle\Twig\OwnedBlocksExtension;

use function Symfony\Component\Clock\now;

// The whole "can this block be cached, and under which tags" decision, in one place: BlockExtension only asks, and BlockCacheTagRegistry stays the dumb kind => resolver map the providers fill.
// It exists because that decision stopped being a per-kind flag the day containers became cacheable: a container's entry holds its slots' rendered html inline, so it inherits both their tags and their right to be cached at all.
class BlockCacheTagResolver
{
    public function __construct(
        private readonly BlockRegistry $registry,
        private readonly BlockCacheTagRegistry $cacheTagRegistry,
        // Optional so a resolver built by hand keeps working: without it a pointer is simply never cached
        private readonly ?SharedBlockRepository $sharedBlockRepository = null,
    ) {
    }

    // Every extra cache tag this block's own entry has to carry, or null when it must not be cached at all. $nextSwitch receives the earliest date ahead at which a block of that entry, itself, a slot or a shared one, appears or goes: the entry expires then, or the page would wait for an edit to show it (see Block::nextSwitchAfter())
    /** @return string[]|null */
    public function resolve(Block $block, ?\DateTimeImmutable &$nextSwitch = null): ?array
    {
        return $this->resolveWithSeen($block, [], now(), $nextSwitch);
    }

    // The earlier of two switches, either missing
    public static function earliest(?\DateTimeImmutable $first, ?\DateTimeImmutable $second): ?\DateTimeImmutable
    {
        return null === $first || (null !== $second && $second < $first) ? $second : $first;
    }

    // The same, carrying the ids already met on the way down so a cycle cannot spin here forever
    /**
     * @param array<int|string, true> $seen
     *
     * @return string[]|null
     */
    private function resolveWithSeen(Block $block, array $seen, \DateTimeImmutable $now, ?\DateTimeImmutable &$nextSwitch): ?array
    {
        $nextSwitch = self::earliest($nextSwitch, $block->nextSwitchAfter($now));
        $kind = $block->getKind();

        if (null === $kind || !$this->registry->has($kind) || !$this->registry->isCacheable($kind)) {
            return null;
        }

        $tags = $this->cacheTagRegistry->getExtraTags($block);

        if (null !== $tags && SharedBlock::POINTER_KIND === $kind) {
            return $this->withSharedTags($block, $tags, $seen, $now, $nextSwitch);
        }

        if (null === $tags || !$this->registry->isContainer($kind)) {
            return $tags;
        }

        return $this->withSlotTags($block, $tags, $seen, $now, $nextSwitch);
    }

    /**
     * A container's slots, whose html its own entry holds verbatim: each contributes its "block_{id}" tag (so editing that slot re-renders the container too, see BlockCacheInvalidationListener) plus whatever its own kind added, and any one of them declining to be cached takes the container down with it - one form and its csrf token, one twig_content varying with the collection item being rendered, and the container's html stops being reusable.
     * Recursive, a nested container inlining its own slots the same way.
     *
     * @param array<int|string, true> $seen
     *
     * @return string[]|null
     */
    private function withSlotTags(Block $block, array $tags, array $seen, \DateTimeImmutable $now, ?\DateTimeImmutable &$nextSwitch): ?array
    {
        $id = $block->getId();
        if (null !== $id) {
            $seen[$id] = true;
        }

        foreach ($block->getSlots() as $slot) {
            $slotKind = $slot->getKind();

            // A slot saved without a kind, or whose kind is no longer registered, renders as nothing at all (see BlockExtension::renderHtml()) - it puts nothing into the container's html either, so it has nothing to invalidate on
            if (null === $slotKind || !$this->registry->has($slotKind)) {
                continue;
            }

            // Guarded rather than trusted, same as BlockCacheInvalidationListener::tagsUpTheChain(): a block already met on the way down is one an imported or hand-edited row put back under itself, and descending into it again would spin here forever. Its tag is already on the entry of the container that first held it, so skipping it loses nothing
            $slotId = $slot->getId();
            if (null !== $slotId && isset($seen[$slotId])) {
                continue;
            }

            $slotTags = $this->resolveWithSeen($slot, $seen, $now, $nextSwitch);

            // A slot still to be flushed has no id yet, so there would be no tag to reach its half of the container's html with
            if (null === $slotTags || null === $slotId) {
                return null;
            }

            $tags = [...$tags, 'block_' . $slotId, ...$slotTags];
        }

        return $tags;
    }

    // A pointer holds its shared block's whole run like a container its slots: it carries that owner's tag, each block's tags, and is not cached as soon as one block is not, the slug's own tag reaching a pointer saved before its shared block existed (see SharedBlockCacheInvalidationListener)
    /**
     * @param array<int|string, true> $seen
     *
     * @return string[]|null
     */
    private function withSharedTags(Block $block, array $tags, array $seen, \DateTimeImmutable $now, ?\DateTimeImmutable &$nextSwitch): ?array
    {
        if (null === $this->sharedBlockRepository) {
            return null;
        }

        $slug = (string) ($block->getData()['slug'] ?? '');
        $tags[] = 'shared_block_' . $slug;

        // A shared block met again on the way down is one showing itself, which renders nothing the second time (see SharedBlockExtension) and so adds nothing to invalidate on
        if (isset($seen['shared:' . $slug])) {
            return $tags;
        }
        $seen['shared:' . $slug] = true;

        $sharedBlock = $this->sharedBlockRepository->findOneBySlug($slug);
        if (null === $sharedBlock) {
            return $tags;
        }

        $tags[] = OwnedBlocksExtension::ownerTag($sharedBlock);

        foreach ($sharedBlock->getBlocks() as $inner) {
            // A block not shown puts nothing in the html but its own tag and, out of its dates, the moment it comes in
            $innerId = $inner->getId();
            if (!$inner->isShownAt($now) && null !== $innerId) {
                $tags[] = 'block_' . $innerId;
                $nextSwitch = self::earliest($nextSwitch, $inner->nextSwitchAfter($now));
                continue;
            }

            $innerTags = $this->resolveWithSeen($inner, $seen, $now, $nextSwitch);
            if (null === $innerTags || null === $innerId) {
                return null;
            }

            $tags = [...$tags, 'block_' . $innerId, ...$innerTags];
        }

        return $tags;
    }
}
