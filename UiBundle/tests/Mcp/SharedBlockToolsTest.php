<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Mcp;

use c975L\ConfigBundle\Mcp\McpGuard;
use c975L\ConfigBundle\Tests\Mcp\McpGuardTestTrait;
use c975L\UiBundle\Entity\SharedBlock;
use c975L\UiBundle\Mcp\SharedBlockTools;
use c975L\UiBundle\Repository\SharedBlockRepository;
use c975L\UiBundle\Service\BlockTextCollector;
use c975L\UiBundle\Service\SharedBlockUsage;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\String\Slugger\AsciiSlugger;

class SharedBlockToolsTest extends TestCase
{
    use McpGuardTestTrait;

    // The list and the read read, the rename writes
    public function testTools(): void
    {
        $tools = iterator_to_array($this->tools()->getMcpTools(), false);

        $this->assertSame(['ui_shared_block_list', 'ui_shared_block_get', 'ui_shared_block_create', 'ui_shared_block_edit'], array_map(static fn ($tool): string => $tool->name, $tools));
        $this->assertSame([false, false, true, true], array_map(static fn ($tool): bool => $tool->writes, $tools));
    }

    // Each shared block with how many pointers show it, none counted as zero
    public function testList(): void
    {
        $repository = $this->createStub(SharedBlockRepository::class);
        $repository->method('findBy')->willReturn([$this->sharedBlock(1), $this->sharedBlock(2)]);
        $usage = $this->createStub(SharedBlockUsage::class);
        $usage->method('countBySlug')->willReturn(['item-1' => 3]);

        $this->assertSame([3, 0], array_column($this->tools($repository, $usage)->list(), 'shownIn'));
    }

    // The texts of its blocks, as the collector finds them
    public function testGet(): void
    {
        $collector = $this->createStub(BlockTextCollector::class);
        $collector->method('collect')->willReturn([['owner' => 'block', 'ownerId' => 5, 'field' => 'title', 'source' => 'text-1', 'label' => 'catalog']]);

        $read = $this->tools($this->holding($this->sharedBlock(1)), collector: $collector)->get(1);

        $this->assertSame([['block' => 'catalog', 'field' => 'title', 'text' => 'text-1']], $read['blocks']);
    }

    // A rename keeps the slug the pages point at, and is flushed once
    public function testEdit(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->once())->method('flush');

        $this->assertSame(['id' => 1, 'name' => 'name-2', 'slug' => 'item-1'], $this->tools($this->holding($this->sharedBlock(1)), entityManager: $entityManager)->edit(1, ' name-2 '));
    }

    // A shared block created under the slug a template names, else one built from its name past those taken, a slug held by another refused
    public function testCreate(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->exactly(2))->method('flush');
        $repository = $this->createStub(SharedBlockRepository::class);
        $repository->method('findOneBySlug')->willReturnCallback(fn (string $slug): ?SharedBlock => 'item-1' === $slug ? $this->sharedBlock(1) : null);
        $tools = $this->tools($repository, entityManager: $entityManager);

        $this->assertSame(['id' => null, 'name' => 'Item 2', 'slug' => 'item-2'], $tools->create(' Item 2 ', 'Item 2'));
        $this->assertSame('item-1-2', $tools->create('Item 1')['slug']);
        $this->assertSame('A shared block already holds the slug "item-1".', $this->refusal(fn () => $tools->create('name-3', 'item-1')));
    }

    // A name the constraints refuse is not flushed
    public function testEditRefusedByTheConstraints(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->never())->method('flush');

        $this->assertSame('item: blank', $this->refusal(fn () => $this->tools($this->holding($this->sharedBlock(1)), entityManager: $entityManager, guard: $this->guard(violation: 'blank'))->edit(1, '')));
    }

    // An unknown id is refused, an account without the editor role before anything is looked up
    public function testRefusals(): void
    {
        $repository = $this->createMock(SharedBlockRepository::class);
        $repository->expects($this->never())->method('find');
        $repository->expects($this->never())->method('findBy');

        $this->assertSame('No shared block 9.', $this->refusal(fn () => $this->tools()->get(9)));
        $this->assertSame('This account may not work on the shared blocks.', $this->refusal(fn () => $this->tools($repository, guard: $this->guard([]))->list()));
        $this->assertSame('This account may not work on the shared blocks.', $this->refusal(fn () => $this->tools($repository, guard: $this->guard([]))->edit(1, 'name-2')));
        $this->assertSame('This account may not work on the shared blocks.', $this->refusal(fn () => $this->tools($repository, guard: $this->guard([]))->create('name-2')));
    }

    // A repository finding the shared block given by its id
    private function holding(SharedBlock $sharedBlock): SharedBlockRepository
    {
        $repository = $this->createStub(SharedBlockRepository::class);
        $repository->method('find')->willReturn($sharedBlock);

        return $repository;
    }

    // A shared block with its id set as Doctrine would
    private function sharedBlock(int $id): SharedBlock
    {
        $sharedBlock = new SharedBlock()->setName('name-' . $id)->setSlug('item-' . $id);
        new \ReflectionProperty(SharedBlock::class, 'id')->setValue($sharedBlock, $id);

        return $sharedBlock;
    }

    // The tools over the services given, an editor account by default
    private function tools(?SharedBlockRepository $repository = null, ?SharedBlockUsage $usage = null, ?BlockTextCollector $collector = null, ?EntityManagerInterface $entityManager = null, ?McpGuard $guard = null): SharedBlockTools
    {
        return new SharedBlockTools(
            $repository ?? $this->createStub(SharedBlockRepository::class),
            $usage ?? $this->createStub(SharedBlockUsage::class),
            $collector ?? $this->createStub(BlockTextCollector::class),
            $entityManager ?? $this->createStub(EntityManagerInterface::class),
            $guard ?? $this->guard(['site-role-editor']),
            new AsciiSlugger(),
        );
    }
}
