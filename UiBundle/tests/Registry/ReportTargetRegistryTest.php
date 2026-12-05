<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Registry;

use c975L\UiBundle\Contract\ReportTargetProviderInterface;
use c975L\UiBundle\Model\ReportTarget;
use c975L\UiBundle\Registry\ReportTargetRegistry;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Translation\TranslatableMessage;

class ReportTargetRegistryTest extends TestCase
{
    private function provider(string $type, ?ReportTarget $target, bool $byDefault = true): ReportTargetProviderInterface
    {
        $provider = $this->createStub(ReportTargetProviderInterface::class);
        $provider->method('isReportedByDefault')->willReturn($byDefault);
        $provider->method('getReportTypes')->willReturn([$type => new TranslatableMessage('label.' . $type)]);
        $provider->method('resolveReportTarget')->willReturn($target);

        return $provider;
    }

    // Each kind answered by the bundle offering it, the first one keeping a kind two would claim
    public function testEachKindIsResolvedByItsProvider(): void
    {
        $registry = new ReportTargetRegistry([
            $this->provider('page', new ReportTarget('item-1', '/item-1')),
            $this->provider('catalog', new ReportTarget('item-2', '/item-2')),
            $this->provider('page', new ReportTarget('other', '/other')),
        ]);

        $this->assertSame(['page', 'catalog'], array_keys($registry->types()));
        $this->assertSame('/item-1', $registry->resolve('page', '1')?->url);
        $this->assertSame('/item-2', $registry->resolve('catalog', '2')?->url);
    }

    // A kind nobody offers resolves to nothing
    public function testAnUnknownKindResolvesToNothing(): void
    {
        $registry = new ReportTargetRegistry([$this->provider('page', new ReportTarget('item-1', '/item-1'))]);

        $this->assertFalse($registry->has('book'));
        $this->assertNull($registry->resolve('book', '1'));
        $this->assertFalse($registry->isReportedByDefault('book'));
    }

    // Whether a kind is open before anyone sets it is its own bundle's call
    public function testTheDefaultIsTheProviders(): void
    {
        $registry = new ReportTargetRegistry([$this->provider('tutorial', null), $this->provider('catalog', null, false)]);

        $this->assertTrue($registry->isReportedByDefault('tutorial'));
        $this->assertFalse($registry->isReportedByDefault('catalog'));
    }
}
