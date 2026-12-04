<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Account;

use c975L\ConfigBundle\Account\ChildrenAccountProvider;
use c975L\ConfigBundle\Entity\Child;
use c975L\ConfigBundle\Repository\ChildRepository;
use c975L\ConfigBundle\Security\ChildProfileLoader;
use c975L\ConfigBundle\Tests\Fixtures\UserStub;
use PHPUnit\Framework\TestCase;

class ChildrenAccountProviderTest extends TestCase
{
    // The section shown on a site offering the profiles only, even without any profile
    public function testSectionOnlyWhenEnabled(): void
    {
        $sections = $this->provider([], true)->getAccountSections(new UserStub());

        $this->assertSame('@c975LConfig/account/_children.html.twig', $sections[0]['template']);
        $this->assertSame([], $sections[0]['context']['children']);
        $this->assertSame([], $this->provider([], false)->getAccountSections(new UserStub()));
    }

    // The profiles in the export of the member's data, kept once the feature is off
    public function testDataExport(): void
    {
        $child = new Child()->setPseudo('item-1')->setBirthYear(2018)->setCreation(new \DateTimeImmutable('2026-01-02T10:00:00+00:00'));

        $this->assertSame(['children' => [['pseudo' => 'item-1', 'birthYear' => 2018, 'creation' => '2026-01-02T10:00:00+00:00', 'lastLogin' => null]]], $this->provider([$child], false)->getAccountData(new UserStub()));
        $this->assertSame([], $this->provider([], true)->getAccountData(new UserStub()));
    }

    // The provider over the profiles given, the feature on or off
    /** @param list<Child> $children */
    private function provider(array $children, bool $enabled): ChildrenAccountProvider
    {
        $repository = $this->createStub(ChildRepository::class);
        $repository->method('findByParent')->willReturn($children);
        $loader = $this->createStub(ChildProfileLoader::class);
        $loader->method('isEnabled')->willReturn($enabled);

        return new ChildrenAccountProvider($repository, $loader);
    }
}
