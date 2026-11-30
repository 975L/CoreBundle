<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Mcp;

use c975L\ConfigBundle\Mcp\McpGuard;
use c975L\ConfigBundle\Mcp\McpTool;
use c975L\UiBundle\Entity\SharedBlock;
use c975L\UiBundle\Repository\SharedBlockRepository;
use c975L\UiBundle\Service\BlockTextCollector;
use c975L\UiBundle\Service\SharedBlockUsage;
use Doctrine\ORM\EntityManagerInterface;
use Mcp\Server\Exception\ToolCallException;

// The shared blocks on the site's MCP endpoint, for an account that edits them on the back office (see SharedBlockCrudController): listed with how many pages show each, read with the texts of their blocks, renamed - their slug kept, so every page keeps pointing at them, and their blocks composed by a human
class SharedBlockTools
{
    public function __construct(
        private readonly SharedBlockRepository $sharedBlockRepository,
        private readonly SharedBlockUsage $sharedBlockUsage,
        private readonly BlockTextCollector $blockTextCollector,
        private readonly EntityManagerInterface $entityManager,
        private readonly McpGuard $guard,
    ) {
    }

    /** @return iterable<McpTool> */
    public function getMcpTools(): iterable
    {
        yield new McpTool('ui_shared_block_list', 'Shared blocks', 'The shared blocks, runs of blocks written once and shown wherever a page places them, by name, each with how many places show it.', $this->list(...));
        yield new McpTool('ui_shared_block_get', 'Shared block', 'A shared block with the texts of its blocks, in the language the site is written in.', $this->get(...));
        yield new McpTool('ui_shared_block_edit', 'Rename a shared block', 'Changes the name a shared block is chosen by on the back office, its slug and every page showing it kept.', $this->edit(...), true);
    }

    // The shared blocks by name, each with how many pointers show it
    /** @return list<array{id: ?int, name: ?string, slug: ?string, shownIn: int}> */
    public function list(): array
    {
        $this->editor();
        $counts = $this->sharedBlockUsage->countBySlug();

        return array_map(
            static fn (SharedBlock $sharedBlock): array => ['id' => $sharedBlock->getId(), 'name' => $sharedBlock->getName(), 'slug' => $sharedBlock->getSlug(), 'shownIn' => $counts[(string) $sharedBlock->getSlug()] ?? 0],
            $this->sharedBlockRepository->findBy([], ['name' => 'ASC']),
        );
    }

    // A shared block with the texts of its blocks, slots included
    /**
     * @param int $sharedBlock id of the shared block
     *
     * @return array{id: ?int, name: ?string, slug: ?string, blocks: list<array{block: string, field: string, text: string}>}
     */
    public function get(int $sharedBlock): array
    {
        $found = $this->found($sharedBlock);
        $blocks = array_map(
            static fn (array $row): array => ['block' => $row['label'], 'field' => $row['field'], 'text' => $row['source']],
            $this->blockTextCollector->collect($found->getBlocks(), (string) $found->getName()),
        );

        return ['id' => $found->getId(), 'name' => $found->getName(), 'slug' => $found->getSlug(), 'blocks' => $blocks];
    }

    // A shared block renamed, refused by the entity's constraints, its slug left as the pointers name it
    /**
     * @param int    $sharedBlock id of the shared block
     * @param string $name        its new name
     *
     * @return array{id: ?int, name: ?string, slug: ?string}
     */
    public function edit(int $sharedBlock, string $name): array
    {
        $found = $this->found($sharedBlock);
        $found->setName(trim($name));
        $this->guard->valid($found);
        $this->entityManager->flush();

        return ['id' => $found->getId(), 'name' => $found->getName(), 'slug' => $found->getSlug()];
    }

    // The shared blocks are the editor's business, as on the back office
    private function editor(): void
    {
        $this->guard->role('site-role-editor', 'This account may not work on the shared blocks.');
    }

    // A shared block by its id, the role checked first
    private function found(int $id): SharedBlock
    {
        $this->editor();
        $sharedBlock = $this->sharedBlockRepository->find($id);
        if (!$sharedBlock instanceof SharedBlock) {
            throw new ToolCallException(sprintf('No shared block %d.', $id));
        }

        return $sharedBlock;
    }
}
