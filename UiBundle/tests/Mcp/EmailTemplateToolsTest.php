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
use c975L\UiBundle\Entity\EmailBlock;
use c975L\UiBundle\Entity\EmailTemplate;
use c975L\UiBundle\Mcp\EmailTemplateTools;
use c975L\UiBundle\Repository\EmailBlockRepository;
use c975L\UiBundle\Repository\EmailTemplateRepository;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class EmailTemplateToolsTest extends TestCase
{
    use McpGuardTestTrait;

    // The list and the read read, the block edit writes
    public function testTools(): void
    {
        $tools = iterator_to_array($this->tools()->getMcpTools(), false);

        $this->assertSame(['ui_email_template_list', 'ui_email_template_get', 'ui_email_block_edit'], array_map(static fn ($tool): string => $tool->name, $tools));
        $this->assertSame([false, false, true], array_map(static fn ($tool): bool => $tool->writes, $tools));
    }

    // A template read block by block, the empty columns left out
    public function testGet(): void
    {
        $template = new EmailTemplate()->setName('catalog')->setLocale('fr');
        $template->addBlock($this->block(5, EmailBlock::TYPE_BUTTON)->setLabel('label-1')->setUrl('{{ url }}'));
        $repository = $this->createStub(EmailTemplateRepository::class);
        $repository->method('find')->willReturn($template);

        $read = $this->tools($repository)->get(1);

        $this->assertSame(['catalog', 'fr', false], [$read['name'], $read['locale'], $read['seeded']]);
        $this->assertSame([['id' => 5, 'type' => 'button', 'label' => 'label-1', 'url' => '{{ url }}']], $read['blocks']);
    }

    // The words go where the kind of the block keeps them, trimmed, flushed once
    #[DataProvider('texts')]
    public function testEdit(string $type, string $key): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->once())->method('flush');

        $edited = $this->tools(blocks: $this->holding($this->block(5, $type)), entityManager: $entityManager)->edit(5, ' text-1 {{ name }} ');

        $this->assertSame('text-1 {{ name }}', $edited[$key]);
    }

    /** @return iterable<array{string, string}> */
    public static function texts(): iterable
    {
        yield [EmailBlock::TYPE_HEADING, 'heading'];
        yield [EmailBlock::TYPE_TEXT, 'content'];
        yield [EmailBlock::TYPE_BUTTON, 'label'];
        yield [EmailBlock::TYPE_IMAGE, 'alt'];
    }

    // Markup and the blocks the code fills in are left to the back office
    #[DataProvider('untouchable')]
    public function testEditRefusesWhatIsNoText(string $type): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->never())->method('flush');

        $this->assertSame(sprintf('The block 5 is a "%s" block: it is edited on the back office.', $type), $this->refusal(fn () => $this->tools(blocks: $this->holding($this->block(5, $type)), entityManager: $entityManager)->edit(5, 'text-1')));
    }

    /** @return iterable<array{string}> */
    public static function untouchable(): iterable
    {
        yield [EmailBlock::TYPE_HTML];
        yield [EmailBlock::TYPE_SLOT];
        yield [EmailBlock::TYPE_FIELDS_TABLE];
    }

    // An unknown id is refused, an editor who is no administrator before anything is looked up
    public function testRefusals(): void
    {
        $repository = $this->createMock(EmailTemplateRepository::class);
        $repository->expects($this->never())->method('findBy');

        $this->assertSame('No e-mail template 9.', $this->refusal(fn () => $this->tools()->get(9)));
        $this->assertSame('No e-mail block 9.', $this->refusal(fn () => $this->tools()->edit(9, 'text-1')));
        $this->assertSame('This account may not work on the e-mail templates.', $this->refusal(fn () => $this->tools($repository, guard: $this->guard(['site-role-editor']))->list()));
    }

    // A repository finding the block given by its id
    private function holding(EmailBlock $block): EmailBlockRepository
    {
        $repository = $this->createStub(EmailBlockRepository::class);
        $repository->method('find')->willReturn($block);

        return $repository;
    }

    // A block of the kind given, with its id set as Doctrine would
    private function block(int $id, string $type): EmailBlock
    {
        $block = new EmailBlock()->setType($type);
        new \ReflectionProperty(EmailBlock::class, 'id')->setValue($block, $id);

        return $block;
    }

    // The tools over the services given, an administrator account by default
    private function tools(?EmailTemplateRepository $repository = null, ?EmailBlockRepository $blocks = null, ?EntityManagerInterface $entityManager = null, ?McpGuard $guard = null): EmailTemplateTools
    {
        return new EmailTemplateTools(
            $repository ?? $this->createStub(EmailTemplateRepository::class),
            $blocks ?? $this->createStub(EmailBlockRepository::class),
            $entityManager ?? $this->createStub(EntityManagerInterface::class),
            $guard ?? $this->guard(['site-role-admin']),
        );
    }
}
