<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Listener;

use c975L\ConfigBundle\Entity\Config;
use c975L\UiBundle\Entity\Report;
use c975L\UiBundle\Entity\ReportSetting;
use c975L\UiBundle\Listener\ReportCacheInvalidationListener;
use c975L\UiBundle\Service\BlockCacheInvalidator;
use c975L\UiBundle\Service\ReportPolicy;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\PostFlushEventArgs;
use Doctrine\ORM\Event\PostPersistEventArgs;
use Doctrine\ORM\Event\PostRemoveEventArgs;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\Cache\TagAwareCacheInterface;

class ReportCacheInvalidationListenerTest extends TestCase
{
    // A kind or a thing set on or off empties what draws the links, once the flush is through
    public function testASettingEmptiesTheLinks(): void
    {
        $cache = $this->createMock(TagAwareCacheInterface::class);
        $cache->expects($this->once())->method('invalidateTags')->with([ReportPolicy::CACHE_TAG, BlockCacheInvalidator::CACHE_TAG_ALL]);
        $entityManager = $this->createStub(EntityManagerInterface::class);

        $listener = new ReportCacheInvalidationListener($cache);
        $listener->postRemove(new PostRemoveEventArgs(new ReportSetting(), $entityManager));
        $listener->postFlush(new PostFlushEventArgs($entityManager));
    }

    // The site's switch does the same, any other setting nothing
    public function testOnlyTheSiteSwitchAmongTheSettings(): void
    {
        $cache = $this->createMock(TagAwareCacheInterface::class);
        $cache->expects($this->once())->method('invalidateTags');
        $entityManager = $this->createStub(EntityManagerInterface::class);

        $listener = new ReportCacheInvalidationListener($cache);
        $listener->postPersist(new PostPersistEventArgs(new Config()->setSlug('site-name'), $entityManager));
        $listener->postFlush(new PostFlushEventArgs($entityManager));
        $listener->postPersist(new PostPersistEventArgs(new Config()->setSlug(ReportPolicy::ENABLE_SLUG), $entityManager));
        $listener->postFlush(new PostFlushEventArgs($entityManager));
    }

    // A report taken in changes no link
    public function testAReportChangesNoLink(): void
    {
        $cache = $this->createMock(TagAwareCacheInterface::class);
        $cache->expects($this->never())->method('invalidateTags');
        $entityManager = $this->createStub(EntityManagerInterface::class);

        $listener = new ReportCacheInvalidationListener($cache);
        $listener->postPersist(new PostPersistEventArgs(new Report(), $entityManager));
        $listener->postFlush(new PostFlushEventArgs($entityManager));
    }
}
