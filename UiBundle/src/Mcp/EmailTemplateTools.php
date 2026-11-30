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
use c975L\UiBundle\Entity\EmailBlock;
use c975L\UiBundle\Entity\EmailTemplate;
use c975L\UiBundle\Repository\EmailBlockRepository;
use c975L\UiBundle\Repository\EmailTemplateRepository;
use Doctrine\ORM\EntityManagerInterface;
use Mcp\Server\Exception\ToolCallException;

// The e-mail templates on the site's MCP endpoint, for an account that edits them on the back office (see EmailTemplateCrudController): listed, read block by block, the words of their headings, texts, buttons and images written - markup, links, the blocks the code fills in and the layout left to a human
class EmailTemplateTools
{
    // The words each kind of block holds, the only ones an agent writes: markup, links, slots and fields tables stay the back office's
    private const array TEXTS = [
        EmailBlock::TYPE_HEADING => 'heading',
        EmailBlock::TYPE_TEXT => 'content',
        EmailBlock::TYPE_BUTTON => 'label',
        EmailBlock::TYPE_IMAGE => 'alt',
    ];

    public function __construct(
        private readonly EmailTemplateRepository $emailTemplateRepository,
        private readonly EmailBlockRepository $emailBlockRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly McpGuard $guard,
    ) {
    }

    /** @return iterable<McpTool> */
    public function getMcpTools(): iterable
    {
        yield new McpTool('ui_email_template_list', 'E-mail templates', 'The e-mails the site sends, one per name and language, by name, each with whether its bundle seeded it.', $this->list(...));
        yield new McpTool('ui_email_template_get', 'E-mail template', 'An e-mail template block by block, in order: each block\'s type and words, "{{ variable }}" placeholders included.', $this->get(...));
        yield new McpTool('ui_email_block_edit', 'Write an e-mail block', 'Changes the words of one heading, text, button or image block of an e-mail, keeping its "{{ variable }}" placeholders, sent as written from the next e-mail on; markup, links and the blocks the code fills in are left to the back office.', $this->edit(...), true);
    }

    // The templates by name, then language
    /** @return list<array{id: ?int, name: ?string, locale: ?string, seeded: bool}> */
    public function list(): array
    {
        $this->admin();

        return array_map(
            static fn (EmailTemplate $template): array => ['id' => $template->getId(), 'name' => $template->getName(), 'locale' => $template->getLocale(), 'seeded' => $template->isRestricted()],
            $this->emailTemplateRepository->findBy([], ['name' => 'ASC', 'locale' => 'ASC']),
        );
    }

    // A template with its blocks in order
    /**
     * @param int $emailTemplate id of the e-mail template
     *
     * @return array{id: ?int, name: ?string, locale: ?string, seeded: bool, blocks: list<array<string, mixed>>}
     */
    public function get(int $emailTemplate): array
    {
        $this->admin();
        $template = $this->emailTemplateRepository->find($emailTemplate);
        if (!$template instanceof EmailTemplate) {
            throw new ToolCallException(sprintf('No e-mail template %d.', $emailTemplate));
        }

        return [
            'id' => $template->getId(),
            'name' => $template->getName(),
            'locale' => $template->getLocale(),
            'seeded' => $template->isRestricted(),
            'blocks' => array_values(array_map($this->block(...), $template->getBlocks()->toArray())),
        ];
    }

    // The words of one block written where its kind keeps them, refused by the block's own constraints
    /**
     * @param int    $block id of the block, as the template gives it
     * @param string $text  its new words, empty to clear them
     *
     * @return array<string, mixed>
     */
    public function edit(int $block, string $text): array
    {
        $this->admin();
        $found = $this->emailBlockRepository->find($block);
        if (!$found instanceof EmailBlock) {
            throw new ToolCallException(sprintf('No e-mail block %d.', $block));
        }
        $property = self::TEXTS[$found->getType()] ?? throw new ToolCallException(sprintf('The block %d is a "%s" block: it is edited on the back office.', $block, $found->getType()));
        $value = '' === trim($text) ? null : trim($text);
        match ($property) {
            'heading' => $found->setHeading($value),
            'content' => $found->setContent($value),
            'label' => $found->setLabel($value),
            default => $found->setAlt($value),
        };
        $this->guard->valid($found);
        $this->entityManager->flush();

        return $this->block($found);
    }

    // The templates are the administrator's business, as on the back office
    private function admin(): void
    {
        $this->guard->role('site-role-admin', 'This account may not work on the e-mail templates.');
    }

    // A block as the tools give it, its words and its link, the empty ones left out
    /** @return array<string, mixed> */
    private function block(EmailBlock $block): array
    {
        return array_filter([
            'id' => $block->getId(),
            'type' => $block->getType(),
            'heading' => $block->getHeading(),
            'content' => $block->getContent(),
            'label' => $block->getLabel(),
            'url' => $block->getUrl(),
            'alt' => $block->getAlt(),
        ], static fn (mixed $value): bool => null !== $value && '' !== $value);
    }
}
