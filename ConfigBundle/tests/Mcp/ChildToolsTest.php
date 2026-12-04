<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Mcp;

use c975L\ConfigBundle\Contract\UserInterface;
use c975L\ConfigBundle\Entity\Child;
use c975L\ConfigBundle\Mcp\ChildTools;
use c975L\ConfigBundle\Repository\ChildRepository;
use c975L\ConfigBundle\Security\ChildProfileLoader;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;

class ChildToolsTest extends TestCase
{
    use McpGuardTestTrait;

    // The profiles an account follows, each with every parent, the first one first
    public function testChildren(): void
    {
        $parent = $this->user('parent@example.com');
        $child = new Child()->setParent($parent)->setPseudo('item-1')->setBirthYear((int) date('Y') - 9)->setCreation(new \DateTimeImmutable('2026-01-02 10:00'));
        $child->addCoParent($this->user('other@example.com'));

        $rows = $this->tools($parent, [$child])->children(' parent@example.com ');

        $this->assertSame([['pseudo' => 'item-1', 'birthYear' => (int) date('Y') - 9, 'creation' => '2026-01-02 10:00', 'lastLogin' => null, 'parents' => ['parent@example.com', 'other@example.com']]], $rows);
    }

    // Refused to a non administrator, on a site without the profiles, for an account unknown or another may not manage
    public function testRefusals(): void
    {
        $parent = $this->user('parent@example.com');

        $this->assertStringContainsString('may not read', $this->refusal(fn () => $this->tools($parent, [], roles: ['site-role-editor'])->children('parent@example.com')));
        $this->assertStringContainsString('child-profiles', $this->refusal(fn () => $this->tools($parent, [], enabled: false)->children('parent@example.com')));
        $this->assertStringContainsString('No account', $this->refusal(fn () => $this->tools(null, [])->children('nobody@example.com')));
        $this->assertStringContainsString('No account', $this->refusal(fn () => $this->tools($parent, [], manages: false)->children('parent@example.com')));
    }

    // A tool reading only
    public function testToolIsReadOnly(): void
    {
        $tools = iterator_to_array($this->tools(null, [])->getMcpTools(), false);

        $this->assertSame(['config_account_children'], array_map(static fn ($tool): string => $tool->name, $tools));
        $this->assertFalse($tools[0]->writes);
    }

    // The tools over the account found, the profiles it follows, the feature and the management right given
    /**
     * @param list<Child>  $children
     * @param list<string> $roles
     */
    private function tools(?UserInterface $found, array $children, array $roles = ['site-role-admin'], bool $enabled = true, bool $manages = true): ChildTools
    {
        $users = $this->createStub(EntityRepository::class);
        $users->method('findOneBy')->willReturn($found);
        $entityManager = $this->createStub(EntityManagerInterface::class);
        $entityManager->method('getRepository')->willReturn($users);
        $security = $this->createStub(Security::class);
        $security->method('isGranted')->willReturn($manages);
        $loader = $this->createStub(ChildProfileLoader::class);
        $loader->method('isEnabled')->willReturn($enabled);
        $repository = $this->createStub(ChildRepository::class);
        $repository->method('findByParent')->willReturn($children);

        return new ChildTools($this->guard($roles), $security, $loader, $repository, $entityManager);
    }

    // An account known by its identifier
    private function user(string $identifier): UserInterface
    {
        $user = $this->createStub(UserInterface::class);
        $user->method('getUserIdentifier')->willReturn($identifier);

        return $user;
    }
}
