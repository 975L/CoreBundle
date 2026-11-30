<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Mcp;

use c975L\ConfigBundle\Entity\UrlMetadata;
use c975L\ConfigBundle\Mcp\McpGuard;
use c975L\ConfigBundle\Mcp\UrlMetadataTools;
use c975L\ConfigBundle\Repository\UrlMetadataRepository;
use c975L\UiBundle\Entity\Media;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

class UrlMetadataToolsTest extends TestCase
{
    use McpGuardTestTrait;

    // The list reads, the edit writes, nothing destroys
    public function testTools(): void
    {
        $tools = iterator_to_array($this->tools()->getMcpTools(), false);

        $this->assertSame(['config_url_metadata_list', 'config_url_metadata_edit'], array_map(static fn ($tool): string => $tool->name, $tools));
        $this->assertSame([false, true], array_map(static fn ($tool): bool => $tool->writes, $tools));
        $this->assertSame([false, false], array_map(static fn ($tool): bool => $tool->destroys, $tools));
    }

    // The rows the repository finds, the share image by its media id
    public function testList(): void
    {
        $media = new Media();
        new \ReflectionProperty(Media::class, 'id')->setValue($media, 7);
        $repository = $this->createMock(UrlMetadataRepository::class);
        $repository->expects($this->once())->method('findForAgents')->with('catalog', true, UrlMetadataTools::LIMIT)->willReturn([$this->urlMetadata(1)->setOgImage($media)]);

        $this->assertSame([['id' => 1, 'path' => '/catalog', 'title' => 'title-1', 'description' => 'description-1', 'image' => 7]], $this->tools($repository)->list('catalog', true));
    }

    // Only what is given is changed, trimmed, an empty text clearing it, flushed once
    public function testEdit(): void
    {
        $urlMetadata = $this->urlMetadata(1);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->once())->method('flush');

        $edited = $this->tools($this->holding($urlMetadata), $entityManager)->edit(1, description: ' ');

        $this->assertSame(['title-1', null], [$edited['title'], $edited['description']]);
        $this->assertSame('title-2', $this->tools($this->holding($urlMetadata))->edit(1, ' title-2 ')['title']);
    }

    // An edit the constraints refuse is not flushed
    public function testEditRefusedByTheConstraints(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->never())->method('flush');

        $this->assertSame('item: too long', $this->refusal(fn () => $this->tools($this->holding($this->urlMetadata(1)), $entityManager, $this->guard(violation: 'too long'))->edit(1, 'title-2')));
    }

    // An unknown id is refused, an account without the editor role before any row is looked up
    public function testRefusals(): void
    {
        $repository = $this->createMock(UrlMetadataRepository::class);
        $repository->expects($this->never())->method('findForAgents');

        $this->assertSame('No url description 9.', $this->refusal(fn () => $this->tools()->edit(9, 'title-2')));
        $this->assertSame('This account may not work on the url descriptions.', $this->refusal(fn () => $this->tools($repository, guard: $this->guard([]))->list()));
    }

    // A repository finding the row given by its id
    private function holding(UrlMetadata $urlMetadata): UrlMetadataRepository
    {
        $repository = $this->createStub(UrlMetadataRepository::class);
        $repository->method('find')->willReturn($urlMetadata);

        return $repository;
    }

    // A row with its id set as Doctrine would
    private function urlMetadata(int $id): UrlMetadata
    {
        $urlMetadata = new UrlMetadata()->setPath('catalog/')->setTitle('title-' . $id)->setSummarySocialNetwork('description-' . $id);
        new \ReflectionProperty(UrlMetadata::class, 'id')->setValue($urlMetadata, $id);

        return $urlMetadata;
    }

    // The tools over the services given, an editor account by default
    private function tools(?UrlMetadataRepository $repository = null, ?EntityManagerInterface $entityManager = null, ?McpGuard $guard = null): UrlMetadataTools
    {
        return new UrlMetadataTools(
            $repository ?? $this->createStub(UrlMetadataRepository::class),
            $entityManager ?? $this->createStub(EntityManagerInterface::class),
            $guard ?? $this->guard(['site-role-editor']),
        );
    }
}
