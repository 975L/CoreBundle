<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Mcp;

use c975L\ConfigBundle\Entity\NotFound;
use c975L\ConfigBundle\Mcp\McpGuard;
use c975L\ConfigBundle\Mcp\NotFoundTools;
use c975L\ConfigBundle\Repository\NotFoundRepository;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

class NotFoundToolsTest extends TestCase
{
    use McpGuardTestTrait;

    // The list reads, the dismissal destroys
    public function testTools(): void
    {
        $tools = iterator_to_array($this->tools()->getMcpTools(), false);

        $this->assertSame(['config_not_found_list', 'config_not_found_delete'], array_map(static fn ($tool): string => $tool->name, $tools));
        $this->assertSame([false, true], array_map(static fn ($tool): bool => $tool->destroys, $tools));
    }

    // The rows the repository finds with their referer, the limit kept within its bounds
    public function testList(): void
    {
        $repository = $this->createMock(NotFoundRepository::class);
        $repository->expects($this->once())->method('findForAgents')->with(false, 1)->willReturn([$this->notFound(1)]);

        $this->assertSame([[
            'id' => 1,
            'path' => '/item-1',
            'referer' => 'https://example.com/catalog',
            'internal' => false,
            'hits' => 3,
            'firstSeen' => '2026-01-02 03:04',
            'lastSeen' => '2026-01-05 06:07',
        ]], $this->tools($repository)->list(false, 0));
    }

    // An administrator dismisses a row
    public function testDelete(): void
    {
        $notFound = $this->notFound(1);
        $repository = $this->createStub(NotFoundRepository::class);
        $repository->method('find')->willReturn($notFound);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->once())->method('remove')->with($notFound);
        $entityManager->expects($this->once())->method('flush');

        $this->assertSame(['id' => 1, 'path' => '/item-1', 'deleted' => true], $this->tools($repository, $entityManager)->delete(1));
    }

    // An unknown id is refused
    public function testUnknownRow(): void
    {
        $this->assertSame('No broken link 9.', $this->refusal(fn () => $this->tools()->delete(9)));
    }

    // An editor reads but may not dismiss, an account without a role reads nothing, as on the back office
    public function testRoles(): void
    {
        $repository = $this->createMock(NotFoundRepository::class);
        $repository->expects($this->never())->method('find');
        $repository->expects($this->never())->method('findForAgents');

        $this->assertSame('This account may not dismiss a broken link.', $this->refusal(fn () => $this->tools($repository, guard: $this->guard(['site-role-editor']))->delete(1)));
        $this->assertSame('This account may not read the broken links.', $this->refusal(fn () => $this->tools($repository, guard: $this->guard([]))->list()));
    }

    // A row with its id set as Doctrine would
    private function notFound(int $id): NotFound
    {
        $notFound = new NotFound()
            ->setPath('/item-' . $id)
            ->setReferer('https://example.com/catalog')
            ->setHits(3)
            ->setFirstSeen(new \DateTimeImmutable('2026-01-02 03:04'))
            ->setLastSeen(new \DateTimeImmutable('2026-01-05 06:07'));
        new \ReflectionProperty(NotFound::class, 'id')->setValue($notFound, $id);

        return $notFound;
    }

    // The tools over the services given, an editor and administrator account by default
    private function tools(?NotFoundRepository $repository = null, ?EntityManagerInterface $entityManager = null, ?McpGuard $guard = null): NotFoundTools
    {
        return new NotFoundTools(
            $repository ?? $this->createStub(NotFoundRepository::class),
            $entityManager ?? $this->createStub(EntityManagerInterface::class),
            $guard ?? $this->guard(),
        );
    }
}
