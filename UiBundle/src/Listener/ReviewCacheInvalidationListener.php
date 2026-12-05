<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Listener;

use c975L\ConfigBundle\Entity\Config;
use c975L\UiBundle\Entity\Form;
use c975L\UiBundle\Entity\Review;
use c975L\UiBundle\Service\ReviewCollectionSourceProvider;
use c975L\UiBundle\Service\ReviewFormSeeder;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\PostFlushEventArgs;
use Doctrine\ORM\Event\PostPersistEventArgs;
use Doctrine\ORM\Event\PostUpdateEventArgs;
use Doctrine\ORM\Event\PreRemoveEventArgs;
use Doctrine\ORM\Events;
use Symfony\Contracts\Cache\TagAwareCacheInterface;

// The cache tag ReviewCollectionSourceProvider declares on its items: a "collection" block showing reviews only renders fresh because the tag is emptied when the entity changes, which a sync doing nothing else than persisting rows gets for free - as does a moderator publishing one, or "ui-enable-reviews" switched off, which a cached wall of reviews would otherwise outlive
#[AsDoctrineListener(event: Events::postPersist)]
#[AsDoctrineListener(event: Events::postUpdate)]
#[AsDoctrineListener(event: Events::preRemove)]
#[AsDoctrineListener(event: Events::postFlush)]
class ReviewCacheInvalidationListener
{
    private const string ENABLE_SLUG = 'ui-enable-reviews';

    // The per-entity events only raise this flag: a sync importing 500 reviews would empty the same tag 500 times, where one call after the flush says exactly the same thing
    private bool $pending = false;

    public function __construct(private readonly TagAwareCacheInterface $cache)
    {
    }

    public function postPersist(PostPersistEventArgs $args): void
    {
        $this->markPending($args->getObject());
    }

    public function postUpdate(PostUpdateEventArgs $args): void
    {
        $this->markPending($args->getObject());
    }

    public function preRemove(PreRemoveEventArgs $args): void
    {
        $this->markPending($args->getObject());
    }

    // Invalidating here rather than on each entity also guarantees the tag is emptied after the rows are written, never before
    public function postFlush(PostFlushEventArgs $args): void
    {
        if (!$this->pending) {
            return;
        }

        $this->pending = false;
        $this->cache->invalidateTags([ReviewCollectionSourceProvider::CACHE_TAG]);
    }

    // A review written or moderated, the setting turning the reviews on and off, or the review form whose switch opens the fold
    private function markPending(object $entity): void
    {
        if ($entity instanceof Review || $this->isSwitch($entity)) {
            $this->pending = true;
        }
    }

    // What turns the reviews or their fold on and off
    private function isSwitch(object $entity): bool
    {
        return ($entity instanceof Config && self::ENABLE_SLUG === $entity->getSlug())
            || ($entity instanceof Form && ReviewFormSeeder::FORM_NAME === $entity->getName());
    }
}
