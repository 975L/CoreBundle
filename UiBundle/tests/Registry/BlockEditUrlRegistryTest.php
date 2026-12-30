<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Registry;

use c975L\UiBundle\Contract\BlockEditUrlProviderInterface;
use c975L\UiBundle\Registry\BlockEditUrlRegistry;
use c975L\UiBundle\Service\SharedBlockEditUrl;
use PHPUnit\Framework\TestCase;

class BlockEditUrlRegistryTest extends TestCase
{
    public function testGetEditUrlsReturnsEmptyArrayWhenNoProviders(): void
    {
        $registry = new BlockEditUrlRegistry();

        $this->assertSame([], $registry->getEditUrls([]));
    }

    public function testGetEditUrlsReturnsSingleProviderResult(): void
    {
        $provider = $this->createStub(BlockEditUrlProviderInterface::class);
        $provider->method('getEditUrls')->willReturn([1 => '/management?entityId=1']);

        $registry = new BlockEditUrlRegistry();
        $registry->addProvider($provider);

        $this->assertSame([1 => '/management?entityId=1'], $registry->getEditUrls([]));
    }

    // Each block is owned by at most one provider - the first provider to resolve a block id wins
    public function testGetEditUrlsKeepsFirstProviderResultForSameBlockId(): void
    {
        $providerA = $this->createStub(BlockEditUrlProviderInterface::class);
        $providerA->method('getEditUrls')->willReturn([1 => '/from-a']);

        $providerB = $this->createStub(BlockEditUrlProviderInterface::class);
        $providerB->method('getEditUrls')->willReturn([1 => '/from-b']);

        $registry = new BlockEditUrlRegistry();
        $registry->addProvider($providerA);
        $registry->addProvider($providerB);

        $this->assertSame([1 => '/from-a'], $registry->getEditUrls([]));
    }

    // EasyAdmin reads a route-time cache map, so a provider may throw on a healthy site; only its hover buttons are lost, never a 500
    public function testGetEditUrlsSkipsAProviderThatThrows(): void
    {
        $failing = $this->createStub(BlockEditUrlProviderInterface::class);
        $failing->method('getEditUrls')->willThrowException(new \TypeError('setDashboard(): Argument #1 must be of type string, null given'));

        $working = $this->createStub(BlockEditUrlProviderInterface::class);
        $working->method('getEditUrls')->willReturn([2 => '/from-working']);

        $registry = new BlockEditUrlRegistry();
        $registry->addProvider($failing);
        $registry->addProvider($working);

        $this->assertSame([2 => '/from-working'], $registry->getEditUrls([]));
    }

    public function testGetEditUrlsKeepsEntriesForDifferentBlockIdsSeparate(): void
    {
        $provider = $this->createStub(BlockEditUrlProviderInterface::class);
        $provider->method('getEditUrls')->willReturn([
            1 => '/a',
            2 => '/b',
        ]);

        $registry = new BlockEditUrlRegistry();
        $registry->addProvider($provider);

        $urls = $registry->getEditUrls([]);
        $this->assertArrayHasKey(1, $urls);
        $this->assertArrayHasKey(2, $urls);
    }

    // A pointer is edited on its shared block's screen, whichever owner also answers for it
    public function testGetEditUrlsLaysTheSharedBlockUrlFirst(): void
    {
        $sharedBlockEditUrl = $this->createStub(SharedBlockEditUrl::class);
        $sharedBlockEditUrl->method('getEditUrls')->willReturn([1 => '/shared']);

        $provider = $this->createStub(BlockEditUrlProviderInterface::class);
        $provider->method('getEditUrls')->willReturn([1 => '/page', 2 => '/page-other']);

        $registry = new BlockEditUrlRegistry($sharedBlockEditUrl);
        $registry->addProvider($provider);

        $this->assertSame([1 => '/shared', 2 => '/page-other'], $registry->getEditUrls([]));
    }

    public function testGetEditUrlsKeepsTheProvidersWhenTheSharedBlockUrlThrows(): void
    {
        $sharedBlockEditUrl = $this->createStub(SharedBlockEditUrl::class);
        $sharedBlockEditUrl->method('getEditUrls')->willThrowException(new \RuntimeException());

        $provider = $this->createStub(BlockEditUrlProviderInterface::class);
        $provider->method('getEditUrls')->willReturn([2 => '/page']);

        $registry = new BlockEditUrlRegistry($sharedBlockEditUrl);
        $registry->addProvider($provider);

        $this->assertSame([2 => '/page'], $registry->getEditUrls([]));
    }
}
