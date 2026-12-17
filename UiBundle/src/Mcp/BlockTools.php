<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Mcp;

use c975L\ConfigBundle\Contract\UserInterface;
use c975L\ConfigBundle\Mcp\McpGuard;
use c975L\ConfigBundle\Mcp\McpTool;
use c975L\UiBundle\Contract\HasBlocksInterface;
use c975L\UiBundle\Entity\Block;
use c975L\UiBundle\Entity\Translation;
use c975L\UiBundle\Registry\BlockOwnerRegistry;
use c975L\UiBundle\Registry\BlockRegistry;
use c975L\UiBundle\Service\BlockRelocator;
use c975L\UiBundle\Service\ContentTranslator;
use c975L\UiBundle\Service\VideoPosterImporter;
use Doctrine\ORM\EntityManagerInterface;
use Mcp\Server\Exception\ToolCallException;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;

// The blocks of every owner a bundle declares (a page, a menu, a book, a gallery, a shared run...), composed as on its screen: the role and the block picker's context the owner's resolver tells, each kind's data submitted through its own form type so its fields, defaults and constraints apply, its words read and written in the other languages of the site as on its language screen; showing, hiding and deleting a block an administrator's
class BlockTools
{
    public function __construct(
        private readonly BlockOwnerRegistry $ownerRegistry,
        private readonly BlockRegistry $blockRegistry,
        private readonly BlockRelocator $relocator,
        private readonly FormFactoryInterface $formFactory,
        private readonly EntityManagerInterface $entityManager,
        private readonly McpGuard $guard,
        private readonly Security $security,
        private readonly ContentTranslator $contentTranslator,
        private readonly ?VideoPosterImporter $videoPosterImporter = null,
    ) {
    }

    /** @return iterable<McpTool> */
    public function getMcpTools(): iterable
    {
        yield new McpTool('ui_block_kinds', 'Block kinds', 'The kinds of blocks an owner\'s picker offers, each with its label, description, category, the fields of its data, whether it holds slots and whether it needs a file uploaded on the back office.', $this->kinds(...));
        yield new McpTool('ui_blocks', 'Blocks', 'The blocks of an owner, in their order, each with its kind, data, hidden flag and slots. Owner types: page, menu, shared_block, book, serie, strip, contributor, book_category, book_settings, gallery_category, product, product_category, shop, crowdfunding, as the installed bundles declare them.', $this->blocks(...));
        yield new McpTool('ui_block_add', 'Add a block', 'Adds a block of a kind the owner\'s picker offers, its data submitted through the kind\'s own form, at a position or last, at the top or in the slots of a container block; seen at once on an owner already shown.', $this->add(...), true);
        yield new McpTool('ui_block_edit', 'Write a block', 'Changes only the data fields given of a block, through its kind\'s own form; seen at once on an owner already shown.', $this->edit(...), true);
        yield new McpTool('ui_block_move', 'Move a block', 'Moves a block to a position, at the top of its owner or into the slots of one of its container blocks.', $this->move(...), true);
        yield new McpTool('ui_block_visibility', 'Show or hide a block', 'For the role that publishes: shows or hides a block on its owner.', $this->visibility(...), true);
        yield new McpTool('ui_block_translation', 'Read a block\'s translation', 'The words of a block a translation covers, each with its source text and what it says in a language of the site other than the one it is written in, null where nobody wrote it.', $this->translation(...));
        yield new McpTool('ui_block_translate', 'Translate a block', 'Writes what a block says in another language of the site, its words named as ui_block_translation lists them ("title", "cards.0.text"), an empty one falling back on the source; the "src" of an external video gives that language a video of its own, the still of its poster following it; seen at once on an owner already shown.', $this->translate(...), true);
        yield new McpTool('ui_block_delete', 'Delete a block', 'For the role that publishes: deletes a block, its slots and files with it.', $this->delete(...), true, true);
    }

    // The kinds the owner's picker offers, with the fields of their data
    /**
     * @param string $ownerType the owner type, as ui_blocks names it
     * @param int    $ownerId   id of the owner
     *
     * @return list<array<string, mixed>>
     */
    public function kinds(string $ownerType, int $ownerId): array
    {
        $owner = $this->owner($ownerType, $ownerId);
        $context = $this->ownerRegistry->context($ownerType, $owner);
        $kinds = [];
        foreach (array_keys($this->blockRegistry->all()) as $kind) {
            if ($this->offered($kind, $context)) {
                $kinds[] = [
                    'kind' => $kind,
                    'label' => $this->blockRegistry->getLabel($kind),
                    'description' => $this->blockRegistry->getDescription($kind),
                    'category' => $this->blockRegistry->getCategory($kind),
                    'fields' => $this->fields($kind),
                    'container' => $this->blockRegistry->isContainer($kind),
                    'needsFile' => $this->blockRegistry->isMediaRequired($kind),
                ];
            }
        }

        return $kinds;
    }

    // The blocks of an owner in their order, with their slots
    /**
     * @param string $ownerType the owner type: page, menu, shared_block, book, serie, gallery_category...
     * @param int    $ownerId   id of the owner
     *
     * @return list<array<string, mixed>>
     */
    public function blocks(string $ownerType, int $ownerId): array
    {
        return array_map($this->describe(...), self::sorted($this->owner($ownerType, $ownerId)->getBlocks()));
    }

    // A block added through its kind's form, at the position given or last, at the top or in a container's slots
    /**
     * @param string               $ownerType the owner type, as ui_blocks names it
     * @param int                  $ownerId   id of the owner
     * @param string               $kind      a kind ui_block_kinds offers
     * @param array<string, mixed> $data      the fields of its data, as ui_block_kinds lists them
     * @param ?int                 $position  its rank from 0, last when none
     * @param ?int                 $container id of a container block of the owner whose slots it joins
     *
     * @return array<string, mixed>
     */
    public function add(string $ownerType, int $ownerId, string $kind, array $data = [], ?int $position = null, ?int $container = null): array
    {
        $owner = $this->owner($ownerType, $ownerId);
        $parent = null === $container ? null : $this->ownedBlock($owner, $container);
        $context = null === $parent ? $this->ownerRegistry->context($ownerType, $owner) : $this->slotContext($parent);
        if (!$this->blockRegistry->has($kind) || !$this->offered($kind, $context)) {
            throw new ToolCallException(sprintf('The kind "%s" is not offered here: read ui_block_kinds.', $kind));
        }
        $block = new Block()->setKind($kind)->setData($this->submitted($kind, [], $data));
        $user = $this->security->getUser();
        $block->setUser($user instanceof UserInterface ? $user : null);
        $this->guard->valid($block);
        $parent?->addSlot($block) ?? $owner->addBlock($block);
        $this->entityManager->persist($block);
        $this->place($parent?->getSlots() ?? $owner->getBlocks(), $block, $position);
        $this->entityManager->flush();

        return $this->describe($block);
    }

    // A block's data fields given changed through its kind's form, the others kept
    /**
     * @param string               $ownerType the owner type, as ui_blocks names it
     * @param int                  $ownerId   id of the owner
     * @param int                  $block     id of the block
     * @param array<string, mixed> $data      the fields changed, as ui_block_kinds lists them
     *
     * @return array<string, mixed>
     */
    public function edit(string $ownerType, int $ownerId, int $block, array $data): array
    {
        $found = $this->ownedBlock($this->owner($ownerType, $ownerId), $block);
        $found->setData($this->submitted((string) $found->getKind(), $found->getData(), $data));
        $this->guard->valid($found);
        $this->entityManager->flush();

        return $this->describe($found);
    }

    // A block moved to a position, at the top of its owner or into a container's slots
    /**
     * @param string $ownerType the owner type, as ui_blocks names it
     * @param int    $ownerId   id of the owner
     * @param int    $block     id of the block
     * @param int    $position  its new rank from 0
     * @param ?int   $container id of the container block it moves into, none for the top of the owner
     *
     * @return array<string, mixed>
     */
    public function move(string $ownerType, int $ownerId, int $block, int $position, ?int $container = null): array
    {
        $owner = $this->owner($ownerType, $ownerId);
        $found = $this->ownedBlock($owner, $block);
        $parent = null === $container ? null : $this->ownedBlock($owner, $container);
        if (null !== $parent && ($parent === $found || !$this->blockRegistry->isAllowedInContext((string) $found->getKind(), $this->slotContext($parent)))) {
            throw new ToolCallException('This container does not take this block.');
        }
        if ($parent !== $found->getParentBlock()) {
            $this->relocator->relocate($found, $owner, $parent);
        }
        $this->place($parent?->getSlots() ?? $owner->getBlocks(), $found, $position);
        $this->entityManager->flush();

        return $this->describe($found);
    }

    // The words of a block a translation covers, with their source and their text in the language given
    /**
     * @param string $ownerType the owner type, as ui_blocks names it
     * @param int    $ownerId   id of the owner
     * @param int    $block     id of the block
     * @param string $locale    a language of the site other than the one it is written in
     *
     * @return array{id: int, locale: string, fields: array<string, array{source: mixed, translation: ?string}>}
     */
    public function translation(string $ownerType, int $ownerId, int $block, string $locale): array
    {
        $found = $this->ownedBlock($this->owner($ownerType, $ownerId), $block);
        $this->locale($locale);
        $stored = $this->contentTranslator->values(Translation::OWNER_BLOCK, (int) $found->getId(), $locale);
        $fields = [];
        foreach ($this->translatable($found) as $field) {
            $fields[$field] = ['source' => ContentTranslator::read($found->getData(), $field), 'translation' => $stored[$field] ?? null];
        }

        return ['id' => (int) $found->getId(), 'locale' => $locale, 'fields' => $fields];
    }

    // A block's words written in another language, those it does not translate refused
    /**
     * @param string                $ownerType the owner type, as ui_blocks names it
     * @param int                   $ownerId   id of the owner
     * @param int                   $block     id of the block
     * @param string                $locale    a language of the site other than the one it is written in
     * @param array<string, string> $fields    word => text, as ui_block_translation names them, an empty text removing the translation
     *
     * @return array{id: int, locale: string, fields: list<string>}
     */
    public function translate(string $ownerType, int $ownerId, int $block, string $locale, array $fields): array
    {
        $found = $this->ownedBlock($this->owner($ownerType, $ownerId), $block);
        $this->locale($locale);
        $unknown = array_diff(array_keys($fields), $this->translatable($found));
        if ([] !== $unknown) {
            throw new ToolCallException(sprintf('The block %d translates no "%s": read ui_block_translation.', $block, implode('", "', $unknown)));
        }
        $this->refuseNonWebLinks($found, $fields);
        $before = $this->contentTranslator->values(Translation::OWNER_BLOCK, (int) $found->getId(), $locale)['src'] ?? null;
        $this->contentTranslator->store(Translation::OWNER_BLOCK, (int) $found->getId(), $locale, array_map(strval(...), $fields));
        $this->translatePoster($found, $locale, $before, $fields);

        return ['id' => (int) $found->getId(), 'locale' => $locale, 'fields' => array_map(strval(...), array_keys($fields))];
    }

    // A language given another video has that video's still put over its poster there, as the language screen does (see VideoPosterImporter::importTranslated)
    /** @param array<string, string> $fields */
    private function translatePoster(Block $block, string $locale, ?string $before, array $fields): void
    {
        if (null === $this->videoPosterImporter || !\array_key_exists('src', $fields)) {
            return;
        }

        // The source video given back is no video of its own, the language keeping the source poster as the language screen does
        $after = '' === trim((string) $fields['src']) || (string) $fields['src'] === ($block->getData()['src'] ?? null) ? null : (string) $fields['src'];
        $this->videoPosterImporter->importTranslated($block, $locale, $before, $after);
        $this->entityManager->flush();
    }

    // A word whose source is a link only takes another web link, never a "javascript:" one the page would run, the form of the source holding it to the same rule
    /** @param array<string, string> $fields */
    private function refuseNonWebLinks(Block $block, array $fields): void
    {
        foreach ($fields as $field => $text) {
            if ('' !== trim((string) $text) && ContentTranslator::isLink(ContentTranslator::read($block->getData(), $field)) && !ContentTranslator::isLink((string) $text)) {
                throw new ToolCallException(sprintf('The "%s" of the block %d takes a link starting with "https://".', $field, (int) $block->getId()));
            }
        }
    }

    // A block shown or hidden, as its eye button does
    /**
     * @param string $ownerType the owner type, as ui_blocks names it
     * @param int    $ownerId   id of the owner
     * @param int    $block     id of the block
     * @param bool   $hidden    true to hide it, false to show it
     *
     * @return array<string, mixed>
     */
    public function visibility(string $ownerType, int $ownerId, int $block, bool $hidden): array
    {
        $found = $this->ownedBlock($this->owner($ownerType, $ownerId, true), $block);
        $found->setHidden($hidden);
        $this->entityManager->flush();

        return $this->describe($found);
    }

    // A block deleted with its slots and files, the others closing up behind it
    /**
     * @param string $ownerType the owner type, as ui_blocks names it
     * @param int    $ownerId   id of the owner
     * @param int    $block     id of the block
     *
     * @return array{id: int}
     */
    public function delete(string $ownerType, int $ownerId, int $block): array
    {
        $owner = $this->owner($ownerType, $ownerId, true);
        $found = $this->ownedBlock($owner, $block);
        $parent = $found->getParentBlock();
        if (null === $parent) {
            $owner->removeBlock($found);
            $owner->reorderBlocks();
        } else {
            $parent->removeSlot($found);
            $parent->reorderSlots();
        }
        $this->entityManager->remove($found);
        $this->entityManager->flush();

        return ['id' => $block];
    }

    // The owner named, refused unless the account holds the role its screen asks, an administrator's for what publishes
    private function owner(string $ownerType, int $ownerId, bool $publishing = false): HasBlocksInterface
    {
        $this->guard->role($publishing ? 'site-role-admin' : $this->ownerRegistry->roleKey($ownerType), 'This account may not compose these blocks.');
        if ($publishing) {
            $this->guard->role($this->ownerRegistry->roleKey($ownerType), 'This account may not compose these blocks.');
        }

        return $this->ownerRegistry->find($ownerType, $ownerId) ?? throw new ToolCallException(sprintf('No %s %d holds blocks.', $ownerType, $ownerId));
    }

    // A block of the owner, at the top or in a container's slots
    private function ownedBlock(HasBlocksInterface $owner, int $id): Block
    {
        $block = $this->entityManager->find(Block::class, $id);
        $root = $block;
        while ($root instanceof Block && null !== $root->getParentBlock()) {
            $root = $root->getParentBlock();
        }
        if (!$block instanceof Block || !$root instanceof Block || !$owner->getBlocks()->contains($root)) {
            throw new ToolCallException(sprintf('The owner has no block %d.', $id));
        }

        return $block;
    }

    // A language a translation may be written in, refused otherwise
    private function locale(string $locale): void
    {
        $locales = $this->contentTranslator->getTranslatableLocales();
        if (!\in_array($locale, $locales, true)) {
            throw new ToolCallException(sprintf('The site is not translated in "%s": %s.', $locale, [] === $locales ? 'it offers no other language' : implode(', ', $locales)));
        }
    }

    // The words of a block a translation covers, the entries of its collections each named
    /** @return list<string> */
    private function translatable(Block $block): array
    {
        $kind = (string) $block->getKind();

        return ContentTranslator::expand($block->getData(), $this->blockRegistry->getTranslatable($kind), $this->blockRegistry->getTranslatableCollections($kind));
    }

    // Whether the owner's picker offers a kind; an owner telling no context is offered only the kinds offered everywhere, a menu's link never reaching a page that way
    private function offered(string $kind, ?string $context): bool
    {
        return $this->blockRegistry->isAllowedInContext($kind, $context) && (null !== $context || [] === $this->blockRegistry->getContexts($kind));
    }

    // The context a container's slots are built with, refused for a block holding none
    private function slotContext(Block $container): string
    {
        if (!$this->blockRegistry->isContainer((string) $container->getKind())) {
            throw new ToolCallException(sprintf('The block %d holds no slots.', (int) $container->getId()));
        }

        return $this->blockRegistry->getSlotContext((string) $container->getKind());
    }

    // The data of a kind once the fields given are submitted through its form over those it had, refused with every message of its constraints
    /**
     * @param array<string, mixed> $current
     * @param array<string, mixed> $given
     *
     * @return array<string, mixed>
     */
    private function submitted(string $kind, array $current, array $given): array
    {
        $form = $this->formFactory->create($this->blockRegistry->getFormClass($kind), $current, ['csrf_protection' => false]);
        $form->submit($given, false);
        if (!$form->isValid()) {
            throw new ToolCallException(self::errors($form));
        }
        $data = $form->getData();

        // Every field of the kind kept as a key, the ones never given left empty, so the kind's template finds each variable it reads
        return (\is_array($data) ? $data : []) + array_map(static fn (FormInterface $child): mixed => $child->getData(), $form->all());
    }

    // The names and types of the fields of a kind's data
    /** @return array<string, string> */
    private function fields(string $kind): array
    {
        $fields = [];
        foreach ($this->formFactory->create($this->blockRegistry->getFormClass($kind), null, ['csrf_protection' => false]) as $name => $child) {
            $fields[(string) $name] = $child->getConfig()->getType()->getBlockPrefix();
        }

        return $fields;
    }

    // A block put at the rank given among its siblings, last when none, the others renumbered around it
    /** @param iterable<Block> $siblings */
    private function place(iterable $siblings, Block $block, ?int $position): void
    {
        $others = array_values(array_filter(self::sorted($siblings), static fn (Block $sibling): bool => $sibling !== $block));
        $rank = null === $position ? \count($others) : max(0, min($position, \count($others)));
        array_splice($others, $rank, 0, [$block]);
        foreach ($others as $index => $sibling) {
            $sibling->setPosition($index);
        }
    }

    // A block as the tools give it, its slots within
    /** @return array<string, mixed> */
    private function describe(Block $block): array
    {
        return [
            'id' => $block->getId(),
            'kind' => $block->getKind(),
            'position' => $block->getPosition(),
            'hidden' => $block->isHidden(),
            'data' => $block->getData(),
            'files' => $block->getMedias()->count(),
            'slots' => array_map($this->describe(...), self::sorted($block->getSlots())),
        ];
    }

    // Blocks in their order
    /**
     * @param iterable<Block> $blocks
     *
     * @return list<Block>
     */
    private static function sorted(iterable $blocks): array
    {
        $list = [...$blocks];
        usort($list, static fn (Block $first, Block $second): int => $first->getPosition() <=> $second->getPosition());

        return $list;
    }

    // Every message a form refused with, each named by its field
    private static function errors(FormInterface $form): string
    {
        $messages = [];
        foreach ($form->getErrors(true) as $error) {
            $origin = $error->getOrigin();
            $messages[] = (null === $origin || $origin === $form ? '' : $origin->getName() . ': ') . $error->getMessage();
        }

        return [] === $messages ? 'The data is refused.' : implode(' ', $messages);
    }
}
