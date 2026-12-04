<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Security;

use c975L\ConfigBundle\Contract\InactivityAwareInterface;
use c975L\ConfigBundle\Entity\Child;
use c975L\ConfigBundle\Repository\ChildRepository;
use c975L\ConfigBundle\Security\ChildProfileLoader;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use PHPUnit\Framework\TestCase;

class ChildProfileLoaderTest extends TestCase
{
    // A child whose parent's account is enabled signs in
    public function testAChildOfAnEnabledParentIsLoaded(): void
    {
        $child = $this->child(true);

        $this->assertSame($child, $this->loader($child)->byPseudo('item-1'));
    }

    // A child whose parent's account is switched off is turned away, though the feature is on
    public function testAChildOfADisabledParentIsTurnedAway(): void
    {
        $this->assertNull($this->loader($this->child(false))->byPseudo('item-1'));
    }

    // A child attached to a parent enabled or not
    private function child(bool $parentEnabled): Child
    {
        $parent = $this->createStub(InactivityAwareInterface::class);
        $parent->method('isEnabled')->willReturn($parentEnabled);

        return new Child()->setParent($parent);
    }

    // The loader with the feature on and the repository finding the given child
    private function loader(Child $child): ChildProfileLoader
    {
        $repository = $this->createStub(ChildRepository::class);
        $repository->method('findOneBy')->willReturn($child);
        $configService = $this->createStub(ConfigServiceInterface::class);
        $configService->method('getBool')->willReturn(true);

        return new ChildProfileLoader($repository, $configService);
    }
}
