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
use c975L\UiBundle\Service\UniqueSlug;
use Doctrine\ORM\EntityManagerInterface;
use Mcp\Server\Exception\ToolCallException;
use Symfony\Component\String\Slugger\SluggerInterface;

// The shared blocks on the site's MCP endpoint, for an account that edits them on the back office (see SharedBlockCrudController): listed with how many pages show each, read with the texts of their blocks, created under the slug a template places them by, renamed - their slug kept, so every page keeps pointing at them - their blocks composed with the ui_block tools (owner type shared_block)
class SharedBlockTools
{
    public function __construct(
        private readonly SharedBlockRepository $sharedBlockRepository,
        private readonly SharedBlockUsage $sharedBlockUsage,
        private readonly BlockTextCollector $blockTextCollector,
        private readonly EntityManagerInterface $entityManager,
        private readonly McpGuard $guard,
        private readonly SluggerInterface $slugger,
    ) {
    }

    /** @return iterable<McpTool> */
    public function getMcpTools(): iterable
    {
        yield new McpTool('ui_shared_block_list', 'Shared blocks', 'The shared blocks, runs of blocks written once and shown wherever a page places them, by name, each with how many places show it.', $this->list(...));
        yield new McpTool('ui_shared_block_get', 'Shared block', 'A shared block with the texts of its blocks, in the language the site is written in.', $this->get(...));
        yield new McpTool('ui_shared_block_create', 'Create a shared block', 'Adds an empty shared block, under the slug a template places it by (render_shared_block) or one built from its name; its blocks are then composed with the ui_block tools, owner type shared_block.', $this->create(...), true);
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

    // An empty shared block, its slug the one given when a template already names it, else built from its name as the back office does, refused when another holds it
    /**
     * @param string $name its name on the back office
     * @param string $slug the slug a template places it by, built from the name when empty
     *
     * @return array{id: ?int, name: ?string, slug: ?string}
     */
    public function create(string $name, string $slug = ''): array
    {
        $this->editor();
        $slug = strtolower($this->slugger->slug(trim($slug))->toString());
        if ('' !== $slug && null !== $this->sharedBlockRepository->findOneBySlug($slug)) {
            throw new ToolCallException(sprintf('A shared block already holds the slug "%s".', $slug));
        }
        $sharedBlock = new SharedBlock()->setName(trim($name));
        $sharedBlock->setSlug('' !== $slug ? $slug : UniqueSlug::build($this->slugger, trim($name), fn (string $candidate): bool => null !== $this->sharedBlockRepository->findOneBySlug($candidate)));
        $this->guard->valid($sharedBlock);
        $this->entityManager->persist($sharedBlock);
        $this->entityManager->flush();

        return ['id' => $sharedBlock->getId(), 'name' => $sharedBlock->getName(), 'slug' => $sharedBlock->getSlug()];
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
