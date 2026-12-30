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
use c975L\UiBundle\Entity\ReportSetting;
use c975L\UiBundle\Service\BlockCacheInvalidator;
use c975L\UiBundle\Service\ReportFormSeeder;
use c975L\UiBundle\Service\ReportPolicy;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\PostFlushEventArgs;
use Doctrine\ORM\Event\PostPersistEventArgs;
use Doctrine\ORM\Event\PostRemoveEventArgs;
use Doctrine\ORM\Event\PostUpdateEventArgs;
use Doctrine\ORM\Events;
use Symfony\Contracts\Cache\TagAwareCacheInterface;

// Empties report links and the blocks cache when a report setting changes, so no cached link 404s or goes missing
#[AsDoctrineListener(event: Events::postPersist)]
#[AsDoctrineListener(event: Events::postUpdate)]
#[AsDoctrineListener(event: Events::postRemove)]
#[AsDoctrineListener(event: Events::postFlush)]
class ReportCacheInvalidationListener
{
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

    public function postRemove(PostRemoveEventArgs $args): void
    {
        $this->markPending($args->getObject());
    }

    // After the rows are written, never before, a concurrent request otherwise caching the old state again
    public function postFlush(PostFlushEventArgs $args): void
    {
        if (!$this->pending) {
            return;
        }

        $this->pending = false;
        $this->cache->invalidateTags([ReportPolicy::CACHE_TAG, BlockCacheInvalidator::CACHE_TAG_ALL]);
    }

    private function markPending(object $entity): void
    {
        if ($entity instanceof ReportSetting || $this->isSiteSwitch($entity)) {
            $this->pending = true;
        }
    }

    // What turns the whole site's reports on or off: its setting, and the report form itself
    private function isSiteSwitch(object $entity): bool
    {
        return ($entity instanceof Config && ReportPolicy::ENABLE_SLUG === $entity->getSlug())
            || ($entity instanceof Form && ReportFormSeeder::FORM_NAME === $entity->getName());
    }
}
