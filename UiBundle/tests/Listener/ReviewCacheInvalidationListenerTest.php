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
use c975L\UiBundle\Entity\Form;
use c975L\UiBundle\Entity\Review;
use c975L\UiBundle\Listener\ReviewCacheInvalidationListener;
use c975L\UiBundle\Service\ReviewCollectionSourceProvider;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\PostFlushEventArgs;
use Doctrine\ORM\Event\PostPersistEventArgs;
use Doctrine\ORM\Event\PostUpdateEventArgs;
use Doctrine\ORM\Event\PreRemoveEventArgs;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\Cache\TagAwareCacheInterface;

class ReviewCacheInvalidationListenerTest extends TestCase
{
    private function createEntityManager(): EntityManagerInterface
    {
        return $this->createStub(EntityManagerInterface::class);
    }

    // A sync does nothing but persist rows, so a collection block showing reviews only renders fresh because of this listener
    public function testPostPersistInvalidatesTheReviewsTagOnFlush(): void
    {
        $cache = $this->createMock(TagAwareCacheInterface::class);
        $cache->expects($this->once())->method('invalidateTags')->with([ReviewCollectionSourceProvider::CACHE_TAG]);

        $listener = new ReviewCacheInvalidationListener($cache);
        $listener->postPersist(new PostPersistEventArgs(new Review(), $this->createEntityManager()));
        $listener->postFlush(new PostFlushEventArgs($this->createEntityManager()));
    }

    // A reply written in the back office is an update, and the page showing it has to follow
    public function testPostUpdateInvalidatesTheReviewsTagOnFlush(): void
    {
        $cache = $this->createMock(TagAwareCacheInterface::class);
        $cache->expects($this->once())->method('invalidateTags')->with([ReviewCollectionSourceProvider::CACHE_TAG]);

        $listener = new ReviewCacheInvalidationListener($cache);
        $listener->postUpdate(new PostUpdateEventArgs(new Review(), $this->createEntityManager()));
        $listener->postFlush(new PostFlushEventArgs($this->createEntityManager()));
    }

    public function testPreRemoveInvalidatesTheReviewsTagOnFlush(): void
    {
        $cache = $this->createMock(TagAwareCacheInterface::class);
        $cache->expects($this->once())->method('invalidateTags')->with([ReviewCollectionSourceProvider::CACHE_TAG]);

        $listener = new ReviewCacheInvalidationListener($cache);
        $listener->preRemove(new PreRemoveEventArgs(new Review(), $this->createEntityManager()));
        $listener->postFlush(new PostFlushEventArgs($this->createEntityManager()));
    }

    // An import of many reviews empties the tag once, not once per row
    public function testTheTagIsInvalidatedOnceWhateverTheNumberOfReviewsSaved(): void
    {
        $cache = $this->createMock(TagAwareCacheInterface::class);
        $cache->expects($this->once())->method('invalidateTags');

        $listener = new ReviewCacheInvalidationListener($cache);

        for ($i = 0; $i < 5; ++$i) {
            $listener->postPersist(new PostPersistEventArgs(new Review(), $this->createEntityManager()));
        }

        $listener->postFlush(new PostFlushEventArgs($this->createEntityManager()));
    }

    // A flush carrying no review of its own must not empty a tag nothing changed
    public function testASecondFlushWithoutAReviewInvalidatesNothing(): void
    {
        $cache = $this->createMock(TagAwareCacheInterface::class);
        $cache->expects($this->once())->method('invalidateTags');

        $listener = new ReviewCacheInvalidationListener($cache);
        $listener->postPersist(new PostPersistEventArgs(new Review(), $this->createEntityManager()));
        $listener->postFlush(new PostFlushEventArgs($this->createEntityManager()));
        $listener->postFlush(new PostFlushEventArgs($this->createEntityManager()));
    }

    // The listener sees every entity the application saves, and only this bundle's own tag is its business
    public function testInvalidateIsSkippedForEntitiesThatAreNotReviews(): void
    {
        $cache = $this->createMock(TagAwareCacheInterface::class);
        $cache->expects($this->never())->method('invalidateTags');

        $listener = new ReviewCacheInvalidationListener($cache);
        $listener->postUpdate(new PostUpdateEventArgs(new \stdClass(), $this->createEntityManager()));
        $listener->postFlush(new PostFlushEventArgs($this->createEntityManager()));
    }

    // Turning the reviews off empties the wall a collection block cached, which no review event would ever do
    public function testSwitchingTheReviewsSettingInvalidatesTheReviewsTag(): void
    {
        $cache = $this->createMock(TagAwareCacheInterface::class);
        $cache->expects($this->once())->method('invalidateTags')->with([ReviewCollectionSourceProvider::CACHE_TAG]);

        $listener = new ReviewCacheInvalidationListener($cache);
        $listener->postUpdate(new PostUpdateEventArgs(new Config()->setSlug('ui-enable-reviews')->setValue('0'), $this->createEntityManager()));
        $listener->postFlush(new PostFlushEventArgs($this->createEntityManager()));
    }

    // Any other setting costs nothing
    public function testAnotherSettingLeavesTheReviewsTagAlone(): void
    {
        $cache = $this->createMock(TagAwareCacheInterface::class);
        $cache->expects($this->never())->method('invalidateTags');

        $listener = new ReviewCacheInvalidationListener($cache);
        $listener->postUpdate(new PostUpdateEventArgs(new Config()->setSlug('site-name')->setValue('x'), $this->createEntityManager()));
        $listener->postFlush(new PostFlushEventArgs($this->createEntityManager()));
    }

    // The review form switched on or off opens or hides the fold a cached section carries, another form costing nothing
    public function testTheReviewFormAloneInvalidatesTheReviewsTag(): void
    {
        $cache = $this->createMock(TagAwareCacheInterface::class);
        $cache->expects($this->once())->method('invalidateTags')->with([ReviewCollectionSourceProvider::CACHE_TAG]);

        $listener = new ReviewCacheInvalidationListener($cache);
        $listener->postUpdate(new PostUpdateEventArgs(new Form()->setName('contact'), $this->createEntityManager()));
        $listener->postFlush(new PostFlushEventArgs($this->createEntityManager()));
        $listener->postUpdate(new PostUpdateEventArgs(new Form()->setName('review'), $this->createEntityManager()));
        $listener->postFlush(new PostFlushEventArgs($this->createEntityManager()));
    }
}
