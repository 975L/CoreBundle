<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Security;

use c975L\ConfigBundle\Entity\Child;
use c975L\ConfigBundle\Security\ChildProfileLoader;
use c975L\ConfigBundle\Security\ChildUserProvider;
use c975L\ConfigBundle\Tests\Fixtures\UserStub;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

class ChildUserProviderTest extends TestCase
{
    // A member found by the site's own provider comes first, a child by their pseudo next
    public function testLoadsAMemberThenAChild(): void
    {
        $member = new UserStub();
        $child = new Child()->setPseudo('item-1');
        $inner = $this->createStub(UserProviderInterface::class);
        $inner->method('loadUserByIdentifier')->willReturnCallback(static fn (string $identifier) => 'member@example.com' === $identifier ? $member : throw new UserNotFoundException());

        $this->assertSame($member, $this->provider($inner, $child)->loadUserByIdentifier('member@example.com'));
        $this->assertSame($child, $this->provider($inner, $child)->loadUserByIdentifier('item-1'));
    }

    // Nobody found either way keeps the site's own refusal
    public function testUnknownIsRefused(): void
    {
        $inner = $this->createStub(UserProviderInterface::class);
        $inner->method('loadUserByIdentifier')->willThrowException(new UserNotFoundException('unknown'));

        $this->expectExceptionMessageIsOrContains('unknown');
        $this->provider($inner, null)->loadUserByIdentifier('item-2');
    }

    // A child is reloaded by their profile, signed out once it is gone, a member by the site's own provider
    public function testRefresh(): void
    {
        $child = new Child()->setPseudo('item-1');
        $member = new UserStub();
        $inner = $this->createStub(UserProviderInterface::class);
        $inner->method('refreshUser')->willReturn($member);

        $this->assertSame($child, $this->provider($inner, $child)->refreshUser($child));
        $this->assertSame($member, $this->provider($inner, $child)->refreshUser($member));
        $this->expectException(UserNotFoundException::class);
        $this->provider($inner, null)->refreshUser($child);
    }

    // Children supported beside whatever the site's own provider supports
    public function testSupportsClass(): void
    {
        $inner = $this->createStub(UserProviderInterface::class);
        $inner->method('supportsClass')->willReturnCallback(static fn (string $class): bool => UserStub::class === $class);

        $this->assertTrue($this->provider($inner, null)->supportsClass(Child::class));
        $this->assertTrue($this->provider($inner, null)->supportsClass(UserStub::class));
        $this->assertFalse($this->provider($inner, null)->supportsClass(\stdClass::class));
    }

    // A child's hash rehashed on their profile, a member's by the site's own provider
    public function testUpgradePassword(): void
    {
        $child = new Child();
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->once())->method('flush');
        $inner = $this->createMockForIntersectionOfInterfaces([UserProviderInterface::class, PasswordUpgraderInterface::class]);
        $inner->expects($this->once())->method('upgradePassword');
        $provider = new ChildUserProvider($inner, $this->createStub(ChildProfileLoader::class), $entityManager);

        $provider->upgradePassword($child, 'hash');
        $provider->upgradePassword(new UserStub(), 'hash');

        $this->assertSame('hash', $child->getPassword());
    }

    // The provider over the site's own one, the loader finding the child given
    private function provider(UserProviderInterface $inner, ?Child $child): ChildUserProvider
    {
        $loader = $this->createStub(ChildProfileLoader::class);
        $loader->method('byPseudo')->willReturn($child);
        $loader->method('byId')->willReturn($child);

        return new ChildUserProvider($inner, $loader, $this->createStub(EntityManagerInterface::class));
    }
}
