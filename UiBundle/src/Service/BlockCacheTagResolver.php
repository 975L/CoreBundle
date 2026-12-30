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

// Single decision on cacheability and tags, since a container inherits its slots' tags and right to be cached
class BlockCacheTagResolver
{
    public function __construct(
        private readonly BlockRegistry $registry,
        private readonly BlockCacheTagRegistry $cacheTagRegistry,
        // Optional so a resolver built by hand keeps working: without it a pointer is simply never cached
        private readonly ?SharedBlockRepository $sharedBlockRepository = null,
    ) {
    }

    // Extra tags, or null if uncacheable; $nextSwitch gets the earliest future show or hide date so the entry expires then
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

    // Container slots add their tags, and any uncacheable one (csrf form...) makes the container uncacheable, recursively
    /**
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

            // A slot without a registered kind renders nothing, so there is nothing to invalidate
            if (null === $slotKind || !$this->registry->has($slotKind)) {
                continue;
            }

            // Skips already visited blocks to avoid infinite loops from self-containing rows, their tags being present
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

    // A pointer inherits its shared block's tags and cacheability, the slug tag covering blocks created later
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
