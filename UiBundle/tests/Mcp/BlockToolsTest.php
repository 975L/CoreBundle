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
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\UiBundle\Contract\BlockOwnerResolverInterface;
use c975L\UiBundle\Contract\BlockOwnerScreenInterface;
use c975L\UiBundle\Contract\HasBlocksInterface;
use c975L\UiBundle\Entity\Block;
use c975L\UiBundle\Entity\Media;
use c975L\UiBundle\Entity\SharedBlock;
use c975L\UiBundle\Mcp\BlockFileReceiver;
use c975L\UiBundle\Mcp\BlockTools;
use c975L\UiBundle\Registry\BlockOwnerRegistry;
use c975L\UiBundle\Registry\BlockRegistry;
use c975L\UiBundle\Service\BlockRelocator;
use c975L\UiBundle\Service\ContentTranslator;
use c975L\UiBundle\Service\MediaTranslator;
use c975L\UiBundle\Service\VideoPosterImporter;
use c975L\UiBundle\Twig\MediaUrlExtension;
use Doctrine\ORM\EntityManagerInterface;
use Mcp\Server\Exception\ToolCallException;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Csrf\CsrfExtension;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\Forms;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Security\Csrf\CsrfTokenManager;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\ConstraintViolation;
use Symfony\Component\Validator\ConstraintViolationList;
use Symfony\Component\Validator\Validation;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

// The blocks of an owner composed as on its screen: the owner's role and picker context, each kind's data through its own form, showing, hiding and deleting an administrator's
class BlockToolsTest extends TestCase
{
    private SharedBlock $owner;

    /** @var array<int, Block> */
    private array $blocks = [];

    protected function setUp(): void
    {
        $this->owner = new SharedBlock();
        foreach ([1 => 'text', 2 => 'text', 3 => 'columns'] as $id => $kind) {
            $block = new Block()->setKind($kind)->setPosition($id - 1)->setData(['title' => 'item-' . $id, 'subtitle' => 'subtitle-' . $id]);
            new \ReflectionProperty(Block::class, 'id')->setValue($block, $id);
            $this->owner->addBlock($block);
            $this->blocks[$id] = $block;
        }
    }

    // An account without the role of the owner's screen is refused, an editor refused what publishes
    public function testRoles(): void
    {
        $this->assertStringContainsString('may not compose', $this->refusal(fn (): array => $this->tools([])->blocks('item', 1)));
        $editor = $this->tools(['site-role-editor']);
        $this->assertCount(3, $editor->blocks('item', 1));
        $this->assertStringContainsString('may not compose', $this->refusal(static fn (): array => $editor->visibility('item', 1, 1, true)));
        $this->assertStringContainsString('may not compose', $this->refusal(static fn (): array => $editor->delete('item', 1, 1)));
        $this->assertStringContainsString('may not compose', $this->refusal(fn (): array => $this->tools(['site-role-editor'], 'site-role-admin')->blocks('item', 1)));
    }

    // A block added through its kind's form at the position given, every field of the kind kept, the others moving down, a kind outside the picker or an empty title refused
    public function testAdd(): void
    {
        $added = $this->tools()->add('item', 1, 'text', ['title' => ' item-4 '], 0);

        $this->assertSame('text', $added['kind']);
        $this->assertSame(0, $added['position']);
        $this->assertSame(['title' => 'item-4', 'subtitle' => null], $added['data']);
        $this->assertSame([1, 2, 3], [$this->blocks[1]->getPosition(), $this->blocks[2]->getPosition(), $this->blocks[3]->getPosition()]);
        $this->assertStringContainsString('not offered here', $this->refusal(fn (): array => $this->tools()->add('item', 1, 'navbar_link')));
        $this->assertStringContainsString('title', $this->refusal(fn (): array => $this->tools()->add('item', 1, 'text', ['title' => ''])));
    }

    // Only the fields given change, a field the stored data lacks added empty, a block of another owner is unknown
    public function testEdit(): void
    {
        $edited = $this->tools()->edit('item', 1, 2, ['title' => 'item-5']);

        $this->assertSame(['title' => 'item-5', 'subtitle' => 'subtitle-2'], $edited['data']);
        $this->blocks[1]->setData(['title' => 'item-1']);
        $this->assertSame(['title' => 'item-6', 'subtitle' => null], $this->tools()->edit('item', 1, 1, ['title' => 'item-6'])['data']);
        $this->assertStringContainsString('no block 9', $this->refusal(fn (): array => $this->tools()->edit('item', 1, 9, [])));
    }

    // The dates a block is shown between, in the site's time: set on adding, kept by an edit naming none, taken off by an empty one, anything else than a date refused
    public function testDates(): void
    {
        $added = $this->tools()->add('item', 1, 'text', ['title' => 'item-4'], showFrom: '2026-12-25 08:00');

        $this->assertSame('2026-12-25 08:00', $added['showFrom']);
        $this->assertNull($added['showUntil']);
        $edited = $this->tools()->edit('item', 1, 2, showUntil: '2027-01-06 00:00');
        $this->assertSame([null, '2027-01-06 00:00'], [$edited['showFrom'], $edited['showUntil']]);
        $this->assertSame('2027-01-06 00:00', $this->tools()->edit('item', 1, 2, ['title' => 'item-5'])['showUntil']);
        $this->assertNull($this->tools()->edit('item', 1, 2, showUntil: '')['showUntil']);
        $this->assertStringContainsString('is not a date', $this->refusal(fn (): array => $this->tools()->edit('item', 1, 2, showFrom: 'christmas')));
    }

    // A block moved into a container's slots then back to the top, a block holding no slots refused as a container
    public function testMove(): void
    {
        $tools = $this->tools();
        $tools->move('item', 1, 1, 0, 3);
        $this->assertSame($this->blocks[3], $this->blocks[1]->getParentBlock());
        $this->assertCount(2, $this->owner->getBlocks());

        $tools->move('item', 1, 1, 0);
        $this->assertNull($this->blocks[1]->getParentBlock());
        $this->assertSame(0, $this->blocks[1]->getPosition());
        $this->assertStringContainsString('holds no slots', $this->refusal(static fn (): array => $tools->move('item', 1, 1, 0, 2)));
    }

    // A block hidden then deleted by an administrator, the others closing up
    public function testVisibilityAndDelete(): void
    {
        $tools = $this->tools();
        $this->assertTrue($tools->visibility('item', 1, 1, true)['hidden']);

        $tools->delete('item', 1, 1);
        $this->assertFalse($this->owner->getBlocks()->contains($this->blocks[1]));
        $this->assertSame(0, $this->blocks[2]->getPosition());
    }

    // The tools named, those that write flagged, replacing a file and deleting the destructive ones
    public function testTools(): void
    {
        $tools = iterator_to_array($this->tools()->getMcpTools(), false);

        $this->assertSame(['ui_block_kinds', 'ui_blocks', 'ui_block_add', 'ui_block_edit', 'ui_block_move', 'ui_block_visibility', 'ui_block_translation', 'ui_block_translate', 'ui_block_files', 'ui_block_file_add', 'ui_block_file_replace', 'ui_block_file_translate', 'ui_block_file_delete', 'ui_block_delete'], array_map(static fn ($tool): string => $tool->name, $tools));
        $this->assertSame([false, false, true, true, true, true, false, true, false, true, true, true, true, true], array_map(static fn ($tool): bool => $tool->writes, $tools));
        $this->assertSame(['ui_block_file_replace', 'ui_block_file_translate', 'ui_block_file_delete', 'ui_block_delete'], array_values(array_map(static fn ($tool): string => $tool->name, array_filter($tools, static fn ($tool): bool => $tool->destroys))));
    }

    // An owner whose resolver tells no context is offered only the kinds offered everywhere
    public function testNoContextOffersOnlyKindsOfferedEverywhere(): void
    {
        $registry = new BlockOwnerRegistry();
        $resolver = $this->createStub(BlockOwnerResolverInterface::class);
        $resolver->method('supports')->willReturn(true);
        $resolver->method('find')->willReturn($this->owner);
        $registry->addProvider($resolver);
        $tools = $this->tools(ownerRegistry: $registry);

        $this->assertNotContains('navbar_link', array_column($tools->kinds('item', 1), 'kind'));
        $this->assertStringContainsString('not offered here', $this->refusal(static fn (): array => $tools->add('item', 1, 'navbar_link', ['title' => 'item-6'])));
    }

    // The kinds the owner's picker offers, with the fields of their data
    public function testKinds(): void
    {
        $kinds = $this->tools()->kinds('item', 1);

        $this->assertSame(['text', 'video', 'columns', 'download', 'film', 'picture'], array_column($kinds, 'kind'));
        $this->assertTrue($kinds[3]['needsFile']);
        $this->assertSame(['title' => 'text', 'subtitle' => 'text'], $kinds[0]['fields']);
    }

    // A block's words read with their source and their text in another language, only those its kind translates
    public function testTranslation(): void
    {
        $contentTranslator = $this->createStub(ContentTranslator::class);
        $contentTranslator->method('getTranslatableLocales')->willReturn(['en']);
        $contentTranslator->method('values')->willReturn(['title' => 'item-en']);

        $this->assertSame(['id' => 1, 'locale' => 'en', 'fields' => ['title' => ['source' => 'item-1', 'translation' => 'item-en']]], $this->tools(contentTranslator: $contentTranslator)->translation('item', 1, 1, 'en'));
    }

    // A block's words written in another language, a word its kind does not translate or a language the site does not offer refused
    public function testTranslate(): void
    {
        $contentTranslator = $this->createMock(ContentTranslator::class);
        $contentTranslator->method('getTranslatableLocales')->willReturn(['en']);
        $contentTranslator->expects($this->once())->method('store')->with('ui_block', 1, 'en', ['title' => 'item-en']);
        $tools = $this->tools(contentTranslator: $contentTranslator);

        $this->assertSame(['id' => 1, 'locale' => 'en', 'fields' => ['title']], $tools->translate('item', 1, 1, 'en', ['title' => 'item-en']));
        $this->assertStringContainsString('translates no "subtitle"', $this->refusal(static fn (): array => $tools->translate('item', 1, 1, 'en', ['subtitle' => 'subtitle-en'])));
        $this->assertStringContainsString('not translated in "es"', $this->refusal(static fn (): array => $tools->translate('item', 1, 1, 'es', ['title' => 'item-es'])));
    }

    // A language given another video has its still imported over the poster, then written by a flush
    public function testTranslatingTheVideoOfALanguageImportsItsPoster(): void
    {
        $this->blocks[2]->setKind('video');
        $contentTranslator = $this->createStub(ContentTranslator::class);
        $contentTranslator->method('getTranslatableLocales')->willReturn(['en']);
        $contentTranslator->method('values')->willReturn(['src' => 'https://example.com/item-2']);
        $importer = $this->createMock(VideoPosterImporter::class);
        $importer->expects($this->once())->method('importTranslated')->with($this->blocks[2], 'en', 'https://example.com/item-2', 'https://example.com/item-3');

        $this->tools(contentTranslator: $contentTranslator, videoPosterImporter: $importer)->translate('item', 1, 2, 'en', ['src' => 'https://example.com/item-3']);
    }

    // A video without a source address holds the one of a language to the same rule
    public function testTranslatingAVideoWithoutASourceGuardsItsLink(): void
    {
        $this->blocks[2]->setKind('video')->setData([]);
        $contentTranslator = $this->createStub(ContentTranslator::class);
        $contentTranslator->method('getTranslatableLocales')->willReturn(['en']);
        $tools = $this->tools(contentTranslator: $contentTranslator);

        $this->assertStringContainsString('takes a link', $this->refusal(static fn (): array => $tools->translate('item', 1, 2, 'en', ['src' => 'javascript:alert(1)'])));
    }

    // A language given back the source video keeps the source poster, and a link that is no web one is refused before anything is stored
    public function testTranslatingTheVideoGuardsItsLink(): void
    {
        $this->blocks[2]->setKind('video')->setData(['src' => 'https://example.com/item-2']);
        $contentTranslator = $this->createStub(ContentTranslator::class);
        $contentTranslator->method('getTranslatableLocales')->willReturn(['en']);
        $importer = $this->createMock(VideoPosterImporter::class);
        $importer->expects($this->once())->method('importTranslated')->with($this->blocks[2], 'en', null, null);
        $tools = $this->tools(contentTranslator: $contentTranslator, videoPosterImporter: $importer);

        $tools->translate('item', 1, 2, 'en', ['src' => 'https://example.com/item-2']);
        $this->assertStringContainsString('takes a link', $this->refusal(static fn (): array => $tools->translate('item', 1, 2, 'en', ['src' => 'javascript://%0Aalert(1)'])));
    }

    // A kind needing a file added with its first one, refused without it, its temporary upload removed once saved
    public function testAddWithItsFile(): void
    {
        $added = $this->tools()->add('item', 1, 'download', ['title' => 'item-4'], file: self::pdf(), filename: 'catalog.pdf');

        $this->assertSame(1, $added['files']);
        $this->assertStringContainsString('needs a file', $this->refusal(fn (): array => $this->tools()->add('item', 1, 'download', ['title' => 'item-5'])));
    }

    // A file added, listed, replaced then deleted under the owner's role, the last one of a kind needing a file kept
    public function testFileAddReplaceAndDelete(): void
    {
        $block = $this->fileBlock(4, 'download');
        $tools = $this->tools();

        $added = $tools->fileAdd('item', 1, 4, self::pdf(), 'catalog.pdf', 'Catalog', true);
        $media = $block->getMedias()->first();
        $this->assertInstanceOf(Media::class, $media);
        $this->assertSame(['Catalog', 0], [$added['name'], $added['position']]);
        $this->assertTrue($media->setFilename('catalog.pdf')->isMembersOnly());
        $this->assertFileDoesNotExist($media->getFile()?->getPathname() ?? '');
        new \ReflectionProperty(Media::class, 'id')->setValue($media, 10);
        $this->assertSame([10], array_column($tools->files('item', 1, 4), 'id'));

        $this->assertNull($tools->fileReplace('item', 1, 4, 10, self::pdf(), 'catalog-2.pdf', '')['name']);
        $replacement = $media->getFile();
        $this->assertInstanceOf(UploadedFile::class, $replacement);
        $this->assertSame('catalog-2.pdf', $replacement->getClientOriginalName());
        $this->assertStringContainsString('needs a file', $this->refusal(static fn (): array => $tools->fileDelete('item', 1, 4, 10)));

        $block->addMedia($media);
        $tools->fileAdd('item', 1, 4, self::pdf(), 'catalog-3.pdf');
        $this->assertSame(['id' => 10], $tools->fileDelete('item', 1, 4, 10));
        $this->assertCount(1, $block->getMedias());
        $this->assertStringContainsString('no file 10', $this->refusal(static fn (): array => $tools->fileDelete('item', 1, 4, 10)));
        $this->assertStringContainsString('may not compose', $this->refusal(fn (): array => $this->tools([])->files('item', 1, 4)));
    }

    // A file refused as its upload form refuses it: a type the kind does not take, no base64, a kind holding no file, a name on a kind taking no PDF
    public function testFileRefusals(): void
    {
        $this->fileBlock(4, 'download');
        $this->fileBlock(5, 'picture');
        $tools = $this->tools();

        $this->assertStringContainsString('mime type', $this->refusal(static fn (): array => $tools->fileAdd('item', 1, 4, base64_encode('item-1'), 'catalog.pdf')));
        $this->assertStringContainsString('no valid base64', $this->refusal(static fn (): array => $tools->fileAdd('item', 1, 4, '%%%', 'catalog.pdf')));
        $this->assertStringContainsString('holds no file', $this->refusal(static fn (): array => $tools->fileAdd('item', 1, 1, self::pdf(), 'catalog.pdf')));
        $this->assertStringContainsString('taking PDFs', $this->refusal(static fn (): array => $tools->fileAdd('item', 1, 5, self::pdf(), 'catalog.pdf', 'Catalog')));
    }

    // A video given a file of its own in a language, staged beside the original under that language's name, then the original given back
    public function testFileTranslate(): void
    {
        $this->videoBlock('video/mp4');
        /** @var \ArrayObject<string, array<string, string|null>> $staged */
        $staged = new \ArrayObject();
        $contentTranslator = $this->createStub(ContentTranslator::class);
        $contentTranslator->method('getTranslatableLocales')->willReturn(['en', 'es']);
        $contentTranslator->method('values')->willReturnCallback(static fn (string $type, int $id, string $locale): array => $staged[$locale] ?? []);
        $contentTranslator->method('stage')->willReturnCallback(static function (string $type, int $id, string $locale, array $values) use ($staged): void {
            $staged[$locale] = $values;
        });
        $tools = $this->tools(contentTranslator: $contentTranslator);

        $translated = $tools->fileTranslate('item', 1, 4, 10, 'en', self::mp4(), 'item-en.mp4');
        $this->assertMatchesRegularExpression('#^medias/site/block-video-4-en-[0-9a-f]{8}\.mp4$#', $translated['translations']['en']);
        $this->assertSame(['en'], array_keys($translated['translations']));
        $this->assertSame('medias/site/block-video-4.mp4', $translated['file']);
        $this->assertSame($translated['translations'], $tools->files('item', 1, 4)[0]['translations']);

        $this->assertSame([], $tools->fileTranslate('item', 1, 4, 10, 'en')['translations']);
    }

    // A language the site does not have, a video of another type than the original's, and a file being the same in every language, all refused
    public function testFileTranslateRefusals(): void
    {
        $media = $this->videoBlock('video/webm');
        $contentTranslator = $this->createStub(ContentTranslator::class);
        $contentTranslator->method('getTranslatableLocales')->willReturn(['en']);
        $tools = $this->tools(contentTranslator: $contentTranslator);

        $this->assertStringContainsString('not translated in "es"', $this->refusal(static fn (): array => $tools->fileTranslate('item', 1, 4, 10, 'es', self::mp4(), 'item-es.mp4')));
        $this->assertStringContainsString('mime type', $this->refusal(static fn (): array => $tools->fileTranslate('item', 1, 4, 10, 'en', self::mp4(), 'item-en.mp4')));
        $media->setMimeType('application/pdf');
        $this->assertStringContainsString('same in every language', $this->refusal(static fn (): array => $tools->fileTranslate('item', 1, 4, 10, 'en', self::pdf(), 'catalog.pdf')));
    }

    // A block 4 hanging a stored video 10 of the type given
    private function videoBlock(string $mimeType): Media
    {
        $media = new Media()->setFilename('medias/site/block-video-4.mp4')->setMimeType($mimeType);
        new \ReflectionProperty(Media::class, 'id')->setValue($media, 10);
        $this->fileBlock(4, 'film')->addMedia($media);

        return $media;
    }

    // The smallest MP4 its bytes are told by, in base64
    private static function mp4(): string
    {
        return base64_encode("\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom\x00\x00\x00\x08free");
    }

    // A block of the kind given joined to the owner under the id given
    private function fileBlock(int $id, string $kind): Block
    {
        $block = new Block()->setKind($kind)->setPosition($id - 1)->setData(['title' => 'item-' . $id]);
        new \ReflectionProperty(Block::class, 'id')->setValue($block, $id);
        $this->owner->addBlock($block);
        $this->blocks[$id] = $block;

        return $block;
    }

    // The smallest PDF its bytes are told by, in base64
    private static function pdf(): string
    {
        return base64_encode("%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");
    }

    // The tools for an account holding the role entries given, over an owner whose screen asks the role entry given
    /** @param list<string> $roles */
    private function tools(array $roles = ['site-role-editor', 'site-role-admin'], string $ownerRole = 'site-role-editor', ?BlockOwnerRegistry $ownerRegistry = null, ?ContentTranslator $contentTranslator = null, ?VideoPosterImporter $videoPosterImporter = null): BlockTools
    {
        $configService = $this->createStub(ConfigServiceInterface::class);
        $configService->method('get')->willReturnCallback(static fn (string $key): string => 'ROLE_' . $key);
        $security = $this->createStub(Security::class);
        $security->method('isGranted')->willReturnCallback(static fn (string $role): bool => \in_array(substr($role, 5), $roles, true));
        $validator = $this->createStub(ValidatorInterface::class);
        $validator->method('validate')->willReturnCallback(self::requiredMedia(...));
        $entityManager = $this->createStub(EntityManagerInterface::class);
        $entityManager->method('find')->willReturnCallback(fn (string $class, mixed $id): ?Block => $this->blocks[$id] ?? null);

        return new BlockTools($ownerRegistry ?? $this->ownerRegistry($ownerRole), $this->blockRegistry(), new BlockRelocator(), Forms::createFormFactoryBuilder()->addExtension(new ValidatorExtension(Validation::createValidator()))->addExtension(new CsrfExtension(new CsrfTokenManager()))->getFormFactory(), $entityManager, new McpGuard($security, $configService, $validator), $security, $contentTranslator ?? $this->createStub(ContentTranslator::class), new BlockFileReceiver($this->blockRegistry(), Validation::createValidator()), $this->createStub(MediaUrlExtension::class), new MediaTranslator($contentTranslator ?? $this->createStub(ContentTranslator::class)), $videoPosterImporter);
    }

    // The one rule of the guard's validator these tests read: a kind needing a file refused without one, as RequiredMediaValidator does
    private static function requiredMedia(mixed $value): ConstraintViolationList
    {
        if ($value instanceof Block && 'download' === $value->getKind() && $value->getMedias()->isEmpty()) {
            return new ConstraintViolationList([new ConstraintViolation('This block needs a file.', null, [], $value, 'medias', null)]);
        }

        return new ConstraintViolationList();
    }

    // Owners of the type "item" whose screen asks the role entry given and offers the "page" context
    private function ownerRegistry(string $role): BlockOwnerRegistry
    {
        $registry = new BlockOwnerRegistry();
        $registry->addProvider(new readonly class ($this->owner, $role) implements BlockOwnerResolverInterface, BlockOwnerScreenInterface {
            public function __construct(private HasBlocksInterface $owner, private string $role)
            {
            }

            public function supports(string $ownerType): bool
            {
                return 'item' === $ownerType;
            }

            public function find(string $ownerType, int $ownerId): ?HasBlocksInterface
            {
                return 1 === $ownerId ? $this->owner : null;
            }

            public function getBlockRoleKey(string $ownerType): string
            {
                return $this->role;
            }

            public function getBlockContext(string $ownerType, HasBlocksInterface $owner): string
            {
                return 'page';
            }
        });

        return $registry;
    }

    // A text kind with a required title, the one word it translates, a container, a navbar link offered in a navbar only, a kind needing a PDF and one taking images
    private function blockRegistry(): BlockRegistry
    {
        $registry = new BlockRegistry($this->createStub(TranslatorInterface::class));
        $registry->register('text', 'label.text', BlockToolsTextType::class, 'text.html.twig', translatable: ['title']);
        $registry->register('video', 'label.video', BlockToolsTextType::class, 'video.html.twig', translatable: ['src']);
        $registry->register('columns', 'label.columns', BlockToolsTextType::class, 'columns.html.twig', container: true);
        $registry->register('navbar_link', 'label.navbar_link', BlockToolsTextType::class, 'link.html.twig', contexts: [BlockRegistry::MENU_NAVBAR_CONTEXT]);
        $registry->register('download', 'label.download', BlockToolsTextType::class, 'download.html.twig', mediaTypes: ['application/pdf'], mediaRequired: true);
        $registry->register('film', 'label.film', BlockToolsTextType::class, 'film.html.twig', mediaTypes: ['video/mp4', 'video/webm', 'image/*']);
        $registry->register('picture', 'label.picture', BlockToolsTextType::class, 'picture.html.twig', mediaTypes: ['image/*']);

        return $registry;
    }

    // The message of the refusal a call ends on, the test failed when it ends on none
    private function refusal(callable $call): string
    {
        try {
            $call();
        } catch (ToolCallException $exception) {
            return $exception->getMessage();
        }

        $this->fail('The call was not refused.');
    }
}

// The data form of the test kinds: a required title and a subtitle
class BlockToolsTextType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, ['constraints' => [new NotBlank()]])
            ->add('subtitle', TextType::class, ['required' => false]);
    }
}
