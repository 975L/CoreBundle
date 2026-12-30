<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Listener;

use c975L\UiBundle\Entity\SharedBlock;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\PostPersistEventArgs;
use Doctrine\ORM\Events;
use Symfony\Contracts\Cache\TagAwareCacheInterface;

// A shared block created after its pointer was cached reaches it through the slug tag
#[AsDoctrineListener(event: Events::postPersist)]
#[AsDoctrineListener(event: Events::postFlush)]
class SharedBlockCacheInvalidationListener
{
    // Emptied after the commit, or a concurrent request would cache the pointer's empty render again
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
        $entity = $args->getObject();

        if ($entity instanceof SharedBlock && null !== $entity->getSlug()) {
            $this->queueTags(['shared_block_' . $entity->getSlug()]);
        }
    }
}
