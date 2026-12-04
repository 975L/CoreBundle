<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Management;

use c975L\ConfigBundle\Management\LinkableRouteProvider;
use c975L\ConfigBundle\Repository\ChildRepository;
use c975L\ConfigBundle\Security\ChildProfileLoader;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ConfigBundle\Service\SiteLocales;
use PHPUnit\Framework\TestCase;

class LinkableRouteProviderTest extends TestCase
{
    // The children's profiles page offered as a menu target on a site offering them only
    public function testChildrenOnlyWhenEnabled(): void
    {
        $this->assertSame(['management', 'config_account', 'config_children'], array_keys($this->provider(true)->getLinkableRoutes()));
        $this->assertSame(['management', 'config_account'], array_keys($this->provider(false)->getLinkableRoutes()));
    }

    // The provider over a site offering the children's profiles or not
    private function provider(bool $enabled): LinkableRouteProvider
    {
        $configService = $this->createStub(ConfigServiceInterface::class);
        $configService->method('getBool')->willReturn($enabled);

        return new LinkableRouteProvider(new SiteLocales(['fr', 'en'], 'fr'), new ChildProfileLoader($this->createStub(ChildRepository::class), $configService));
    }
}
