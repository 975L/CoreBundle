<?php

/*
 * (c) 2027: 975L <contact@975l.com>
 * (c) 2027: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Account;

use c975L\ConfigBundle\Account\AccountMenuBuilder;
use c975L\ConfigBundle\Account\AccountMenuProviderInterface;
use c975L\ConfigBundle\Contract\UserInterface;
use c975L\ConfigBundle\Twig\AccountMenuExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;

class AccountMenuBuilderTest extends TestCase
{
    // Every provider's menus in one list, the lowest position first, a position left out counting as 0
    public function testMergesAndOrdersTheMenusOfEveryProvider(): void
    {
        $builder = $this->builder(['ROLE_USER'], [$this->menu('label.orders', 'ROLE_USER') + ['position' => 20]], [], [$this->menu('label.catalog', 'ROLE_USER')]);

        $this->assertSame(['label.catalog', 'label.orders'], array_column($builder->getMenus(), 'label'));
        $this->assertSame([0, 20], array_column($builder->getMenus(), 'position'));
    }

    // A menu the visitor has no right to open is left out, the others staying a list a template may walk
    public function testKeepsTheMenusTheVisitorMayOpen(): void
    {
        $builder = $this->builder(['CATALOG_OWNER'], [$this->menu('label.orders', 'ROLE_ADMIN'), $this->menu('label.catalog', 'CATALOG_OWNER')]);

        $this->assertSame([$this->menu('label.catalog', 'CATALOG_OWNER') + ['position' => 0]], new AccountMenuExtension($builder)->accountMenus());
    }

    // A guest gets none, whatever a voter would answer, and no provider is asked
    public function testAGuestGetsNoMenu(): void
    {
        $provider = $this->createMock(AccountMenuProviderInterface::class);
        $provider->expects($this->never())->method('getAccountMenus');
        $security = $this->createStub(Security::class);
        $security->method('isGranted')->willReturn(true);

        $this->assertSame([], new AccountMenuBuilder([$provider], $security)->getMenus());
    }

    // A menu of one link, opened by the given right
    /** @return array{label: string, translation_domain: string, role: string, links: list<array{route: string, label: string}>} */
    private function menu(string $label, string $role): array
    {
        return ['label' => $label, 'translation_domain' => 'messages', 'role' => $role, 'links' => [['route' => 'catalog', 'label' => $label]]];
    }

    // A builder read by a signed-in visitor holding the given rights, one provider for each list of menus
    /**
     * @param list<string>                                                                                                                           $granted
     * @param list<array{label: string, translation_domain: string, role: string, links: list<array{route: string, label: string}>, position?: int}> ...$menus
     */
    private function builder(array $granted, array ...$menus): AccountMenuBuilder
    {
        $security = $this->createStub(Security::class);
        $security->method('getUser')->willReturn($this->createStub(UserInterface::class));
        $security->method('isGranted')->willReturnCallback(static fn (string $role): bool => \in_array($role, $granted, true));

        return new AccountMenuBuilder(array_map(function (array $provided): AccountMenuProviderInterface {
            $provider = $this->createStub(AccountMenuProviderInterface::class);
            $provider->method('getAccountMenus')->willReturn($provided);

            return $provider;
        }, $menus), $security);
    }
}
