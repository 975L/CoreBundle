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
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ConfigBundle\Service\ConfigTranslator;
use c975L\UiBundle\Entity\Block;
use c975L\UiBundle\Entity\Translation;
use c975L\UiBundle\Listener\LegalPlaceholderCacheListener;
use c975L\UiBundle\Service\LegalModelCacheTagProvider;
use c975L\UiBundle\Service\LegalModelPlaceholders;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\PostFlushEventArgs;
use Doctrine\ORM\Event\PostPersistEventArgs;
use Doctrine\ORM\Event\PostRemoveEventArgs;
use Doctrine\ORM\Event\PostUpdateEventArgs;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\Cache\TagAwareCacheInterface;

class LegalPlaceholderCacheListenerTest extends TestCase
{
    private function listener(TagAwareCacheInterface $cache): LegalPlaceholderCacheListener
    {
        return new LegalPlaceholderCacheListener(
            $cache,
            new LegalModelPlaceholders($this->createStub(ConfigServiceInterface::class))
        );
    }

    private function config(string $slug): Config
    {
        return new Config()->setSlug($slug)->setValue('whatever');
    }

    private function entityManager(): EntityManagerInterface
    {
        return $this->createStub(EntityManagerInterface::class);
    }

    // The whole point: a legal_model's cached render has the contact email baked into it, and no Block ever changed
    public function testEditingAPlaceholderConfigInvalidatesTheLegalTagOnFlush(): void
    {
        $cache = $this->createMock(TagAwareCacheInterface::class);
        $cache->expects($this->once())->method('invalidateTags')
            ->with([LegalModelCacheTagProvider::CACHE_TAG]);

        $listener = $this->listener($cache);
        $listener->postUpdate(new PostUpdateEventArgs($this->config('site-contact-email'), $this->entityManager()));
        $listener->postFlush(new PostFlushEventArgs($this->entityManager()));
    }

    // A legal setting written in another language is baked into that language's render as much as its typed value is; a translation of anything else is not
    public function testTranslatingASettingInvalidatesTheLegalTag(): void
    {
        $cache = $this->createMock(TagAwareCacheInterface::class);
        $cache->expects($this->once())->method('invalidateTags')->with([LegalModelCacheTagProvider::CACHE_TAG]);

        $listener = $this->listener($cache);
        $listener->postPersist(new PostPersistEventArgs(new Translation(ConfigTranslator::OWNER, 4, 'value', 'en'), $this->entityManager()));
        $listener->postFlush(new PostFlushEventArgs($this->entityManager()));

        $untouched = $this->createMock(TagAwareCacheInterface::class);
        $untouched->expects($this->never())->method('invalidateTags');

        $other = $this->listener($untouched);
        $other->postPersist(new PostPersistEventArgs(new Translation(Translation::OWNER_BLOCK, 4, 'title', 'en'), $this->entityManager()));
        $other->postFlush(new PostFlushEventArgs($this->entityManager()));
    }

    public function testPersistedAndRemovedConfigsAlsoInvalidate(): void
    {
        foreach (['postPersist', 'postRemove'] as $event) {
            $cache = $this->createMock(TagAwareCacheInterface::class);
            $cache->expects($this->once())->method('invalidateTags');

            $listener = $this->listener($cache);
            $args = 'postPersist' === $event
                ? new PostPersistEventArgs($this->config('site-name'), $this->entityManager())
                : new PostRemoveEventArgs($this->config('site-name'), $this->entityManager());
            $listener->{$event}($args);
            $listener->postFlush(new PostFlushEventArgs($this->entityManager()));
        }
    }

    // The back-office saves the whole config group in one flush - one invalidation, not one per row
    public function testTheWholeGroupSavedAtOnceInvalidatesOnlyOnce(): void
    {
        $cache = $this->createMock(TagAwareCacheInterface::class);
        $cache->expects($this->once())->method('invalidateTags');

        $listener = $this->listener($cache);
        foreach (['site-name', 'site-owner', 'site-contact-email'] as $slug) {
            $listener->postUpdate(new PostUpdateEventArgs($this->config($slug), $this->entityManager()));
        }
        $listener->postFlush(new PostFlushEventArgs($this->entityManager()));
    }

    // The bug this was written for: a model branching on a setting it never prints depends on it just as much, and "site-has-accounts" turned off left the account sections standing on an already rendered page
    #[TestWith(['site-has-accounts'])]
    #[TestWith(['site-url'])]
    public function testASettingTheModelsOnlyBranchOnAlsoInvalidates(string $slug): void
    {
        $cache = $this->createMock(TagAwareCacheInterface::class);
        $cache->expects($this->once())->method('invalidateTags')
            ->with([LegalModelCacheTagProvider::CACHE_TAG]);

        $listener = $this->listener($cache);
        $listener->postUpdate(new PostUpdateEventArgs($this->config($slug), $this->entityManager()));
        $listener->postFlush(new PostFlushEventArgs($this->entityManager()));
    }

    // The connectors a model names: the privacy and cookies policies describe the captcha, audience, age verification, map and sign-in services in use, and switching one on left the cached paragraph missing
    #[DataProvider('connectorSlugs')]
    public function testAConnectorTheModelsNameAlsoInvalidates(string $slug): void
    {
        $cache = $this->createMock(TagAwareCacheInterface::class);
        $cache->expects($this->once())->method('invalidateTags')
            ->with([LegalModelCacheTagProvider::CACHE_TAG]);

        $listener = $this->listener($cache);
        $listener->postUpdate(new PostUpdateEventArgs($this->config($slug), $this->entityManager()));
        $listener->postFlush(new PostFlushEventArgs($this->entityManager()));
    }

    /** @return iterable<string, array{string}> */
    public static function connectorSlugs(): iterable
    {
        yield 'captcha' => ['captcha-provider'];
        yield 'captcha key' => ['captcha-recaptcha-site-key'];
        yield 'analytics' => ['analytics-provider'];
        yield 'age verification' => ['age-verification-provider'];
        yield 'map' => ['ui-map-provider'];
        yield 'sign-in' => ['login-google-oauth-client-id'];
    }

    // A config the legal models are not allowed to print, and any other entity, must cost nothing
    public function testUnrelatedConfigsAndEntitiesLeaveTheCacheAlone(): void
    {
        $cache = $this->createMock(TagAwareCacheInterface::class);
        $cache->expects($this->never())->method('invalidateTags');

        $listener = $this->listener($cache);
        $listener->postUpdate(new PostUpdateEventArgs($this->config('theme-color-primary'), $this->entityManager()));
        $listener->postUpdate(new PostUpdateEventArgs(new Block(), $this->entityManager()));
        $listener->postFlush(new PostFlushEventArgs($this->entityManager()));
    }

    // The flag is consumed, so a later unrelated flush does not invalidate a second time
    public function testTheStaleFlagIsResetAfterTheFlush(): void
    {
        $cache = $this->createMock(TagAwareCacheInterface::class);
        $cache->expects($this->once())->method('invalidateTags');

        $listener = $this->listener($cache);
        $listener->postUpdate(new PostUpdateEventArgs($this->config('site-dpo'), $this->entityManager()));
        $listener->postFlush(new PostFlushEventArgs($this->entityManager()));
        $listener->postFlush(new PostFlushEventArgs($this->entityManager()));
    }
}
