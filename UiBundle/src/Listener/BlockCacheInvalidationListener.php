<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Listener;

use c975L\UiBundle\Entity\Block;
use c975L\UiBundle\Entity\Media;
use c975L\UiBundle\Entity\Translation;
use c975L\UiBundle\Twig\MediaExtension;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\PostPersistEventArgs;
use Doctrine\ORM\Event\PostUpdateEventArgs;
use Doctrine\ORM\Event\PreRemoveEventArgs;
use Doctrine\ORM\Events;
use Symfony\Contracts\Cache\TagAwareCacheInterface;

// Invalidates on any Block or Media flush; postPersist too, as adding a media to a cached block is an INSERT
#[AsDoctrineListener(event: Events::postPersist)]
#[AsDoctrineListener(event: Events::postUpdate)]
#[AsDoctrineListener(event: Events::preRemove)]
#[AsDoctrineListener(event: Events::postFlush)]
class BlockCacheInvalidationListener
{
    // The tags are gathered on each event, while the change set still says where each entity was, and emptied after the commit
    use PostFlushTagInvalidationTrait;

    public function __construct(private readonly TagAwareCacheInterface $cache)
    {
    }

    private function tagCache(): TagAwareCacheInterface
    {
        return $this->cache;
    }

    public function postPersist(PostPersistEventArgs $args): void
    {
        $this->invalidate($args->getObject(), $args->getObjectManager());
    }

    public function postUpdate(PostUpdateEventArgs $args): void
    {
        $this->invalidate($args->getObject(), $args->getObjectManager());
    }

    public function preRemove(PreRemoveEventArgs $args): void
    {
        $this->invalidate($args->getObject(), $args->getObjectManager());
    }

    private function invalidate(object $entity, EntityManagerInterface $em): void
    {
        // A media entering or leaving a role both go stale, and the role it had is gone from it by now - see MediaExtension::preloadSingletonRoles() and getRandomSiteMedia()
        if ($entity instanceof Media) {
            $this->queueTags([MediaExtension::MEDIA_SINGLETONS_CACHE_TAG, MediaExtension::MEDIA_ROLES_CACHE_TAG]);
        }

        $block = match (true) {
            $entity instanceof Block => $entity,
            $entity instanceof Media => $this->resolveMediaBlock($entity, $em),
            // A block's translation is a row of another table, so nothing touches the block itself and its render in that language would go on being served as it stands
            $entity instanceof Translation => $this->resolveTranslatedBlock($entity, $em),
            default => null,
        };

        if (null === $block) {
            return;
        }

        $this->queueTags($this->tagsUpTheChain($block, $em));
    }

    // Block the translation dresses, as a media translation stales its block's cache with no postUpdate firing
    private function resolveTranslatedBlock(Translation $translation, EntityManagerInterface $em): ?Block
    {
        return match ($translation->getOwnerType()) {
            Translation::OWNER_BLOCK => $em->getRepository(Block::class)->find($translation->getOwnerId()),
            Translation::OWNER_MEDIA => $this->resolveTranslatedMediaBlock($translation, $em),
            default => null,
        };
    }

    // Block tag plus every container above, since a container's cached html holds its slots verbatim
    /** @return string[] */
    private function tagsUpTheChain(Block $block, EntityManagerInterface $em): array
    {
        $tags = [];

        // Guarded rather than trusted: a container and one of its own slots pointing back at each other would otherwise spin here forever
        $seen = [];
        for ($current = $block; null !== $current; $current = $this->resolveParentBlock($current, $em)) {
            $id = $current->getId();
            if (null === $id || isset($seen[$id])) {
                break;
            }
            $seen[$id] = true;
            $tags[] = 'block_' . $id;
        }

        return $tags;
    }

    // removeSlot() nulls the owner before flush, so the change set is what still holds the former container
    private function resolveParentBlock(Block $block, EntityManagerInterface $em): ?Block
    {
        return $this->resolveOwner($block, 'parentBlock', $block->getParentBlock(), $em);
    }

    // The block a translated media hangs from, the media itself being read back from its id - a translation names its owner rather than pointing at it (see Translation)
    private function resolveTranslatedMediaBlock(Translation $translation, EntityManagerInterface $em): ?Block
    {
        $media = $em->getRepository(Media::class)->find($translation->getOwnerId());

        return $media instanceof Media ? $this->resolveMediaBlock($media, $em) : null;
    }

    // removeMedia() nulls $media->getBlock() well before flush, so it is already null here
    private function resolveMediaBlock(Media $media, EntityManagerInterface $em): ?Block
    {
        return $this->resolveOwner($media, 'block', $media->getBlock(), $em);
    }

    // Change set first for the former block, as computeChangeSets() overwrites the original data with null
    private function resolveOwner(object $entity, string $field, ?Block $current, EntityManagerInterface $em): ?Block
    {
        if (null !== $current) {
            return $current;
        }

        $unitOfWork = $em->getUnitOfWork();
        $owner = $unitOfWork->getEntityChangeSet($entity)[$field][0]
            ?? ($unitOfWork->getOriginalEntityData($entity)[$field] ?? null);

        return $owner instanceof Block ? $owner : null;
    }
}
