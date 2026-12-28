<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Management;

use c975L\UiBundle\Entity\Block;
use c975L\UiBundle\Entity\Media;
use c975L\UiBundle\Management\BlockDataImporter;
use c975L\UiBundle\Registry\FormBlockDependencyRegistry;
use c975L\UiBundle\Service\TranslationCopier;
use c975L\UiBundle\Validator\FixedIconFormat;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Validator\ConstraintViolation;
use Symfony\Component\Validator\ConstraintViolationList;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Vich\UploaderBundle\FileAbstraction\ReplacingFile;

class BlockDataImporterTest extends TestCase
{
    public function testBuildBlocksReturnsEmptyArrayForNoBlocksData(): void
    {
        $em = $this->createStub(EntityManagerInterface::class);
        $blocks = new BlockDataImporter($em, $this->createStub(FormBlockDependencyRegistry::class), $this->createStub(ValidatorInterface::class))->buildBlocks([], null);

        $this->assertSame([], $blocks);
    }

    public function testBuildBlocksRebuildsKindPositionDataAnimationAndPersistsTheBlock(): void
    {
        $persisted = [];
        $em = $this->createStub(EntityManagerInterface::class);
        $em->method('persist')->willReturnCallback(static function (object $entity) use (&$persisted): void {
            $persisted[] = $entity;
        });

        $defaultPagesImporter = $this->createMock(FormBlockDependencyRegistry::class);
        $defaultPagesImporter->expects($this->once())
            ->method('ensureDependenciesExist')
            ->with(['kind' => 'form', 'position' => 1, 'data' => ['name' => 'contact'], 'animation' => 'fade-in']);

        $blocks = new BlockDataImporter($em, $defaultPagesImporter, $this->createStub(ValidatorInterface::class))->buildBlocks([
            ['kind' => 'form', 'position' => 1, 'data' => ['name' => 'contact'], 'animation' => 'fade-in'],
        ], null);

        $this->assertCount(1, $blocks);
        $this->assertSame('form', $blocks[0]->getKind());
        $this->assertSame(1, $blocks[0]->getPosition());
        $this->assertSame(['name' => 'contact'], $blocks[0]->getData());
        $this->assertSame('fade-in', $blocks[0]->getAnimation());
        $this->assertSame([$blocks[0]], $persisted);
    }

    // The archive's translations are handed to the copier with the block they belong to, to be written once it has an id
    public function testBuildBlocksHandsTheTranslationsToTheCopier(): void
    {
        $copier = $this->createMock(TranslationCopier::class);
        $copier->expects($this->once())
            ->method('carry')
            ->with('ui_block', $this->isInstanceOf(Block::class), ['en' => ['content' => 'Hello']]);

        new BlockDataImporter($this->createStub(EntityManagerInterface::class), $this->createStub(FormBlockDependencyRegistry::class), $this->createStub(ValidatorInterface::class), $copier)->buildBlocks([
            ['kind' => 'text', 'position' => 0, 'translations' => ['en' => ['content' => 'Hello']]],
            ['kind' => 'text', 'position' => 1],
        ], null);
    }

    // A language's file the archive names after anything but the media's own, or in a refused format (avif), never reaches a row, the translated texts beside it going through
    public function testBuildMediaDropsATranslatedFileNotNamedAfterTheMedia(): void
    {
        $copier = $this->createMock(TranslationCopier::class);
        $copier->expects($this->once())
            ->method('carry')
            ->with('ui_media', $this->isInstanceOf(Media::class), ['en' => ['label' => 'Shop', 'filename' => 'medias/hero-en-1a2b3c4d.webp'], 'fr' => ['label' => 'Boutique'], 'es' => ['label' => 'Tienda']]);

        new BlockDataImporter($this->createStub(EntityManagerInterface::class), $this->createStub(FormBlockDependencyRegistry::class), $this->createStub(ValidatorInterface::class), $copier)->buildMedia([
            'originalFilename' => 'hero.webp',
            'translations' => ['en' => ['label' => 'Shop', 'filename' => 'medias/hero-en-1a2b3c4d.webp'], 'fr' => ['label' => 'Boutique', 'filename' => 'index.php'], 'es' => ['label' => 'Tienda', 'filename' => 'medias/hero-es-1a2b3c4d.avif']],
        ], null);
    }

    // The dates come back as they were exported, in the importing site's time since the column keeps no offset, and an archive written before them, or holding a broken one, lands without any
    public function testBuildBlocksRestoresTheDatesOfABlock(): void
    {
        $em = $this->createStub(EntityManagerInterface::class);
        $blocks = new BlockDataImporter($em, $this->createStub(FormBlockDependencyRegistry::class), $this->createStub(ValidatorInterface::class))->buildBlocks([
            ['kind' => 'text', 'position' => 0, 'showFrom' => '2026-12-25T08:00:00+01:00', 'showUntil' => 'tomorrow'],
            ['kind' => 'text', 'position' => 1],
        ], null);

        $this->assertEquals(new \DateTimeImmutable('2026-12-25 08:00:00+01:00'), $blocks[0]->getShowFrom());
        $this->assertSame(date_default_timezone_get(), $blocks[0]->getShowFrom()?->getTimezone()->getName());
        $this->assertNull($blocks[0]->getShowUntil());
        $this->assertNull($blocks[1]->getShowFrom());
    }

    // A block set aside comes back set aside, an archive taken mid-redesign restoring the page in the very state it was exported from
    public function testBuildBlocksRestoresABlockAsHidden(): void
    {
        $em = $this->createStub(EntityManagerInterface::class);
        $blocks = new BlockDataImporter($em, $this->createStub(FormBlockDependencyRegistry::class), $this->createStub(ValidatorInterface::class))->buildBlocks([
            ['kind' => 'text', 'position' => 0, 'hidden' => true],
        ], null);

        $this->assertTrue($blocks[0]->isHidden());
    }

    // Every archive written before the flag existed carries no "hidden" key at all, and its blocks land visible - what the column's own default says too
    public function testBuildBlocksLandsAnArchiveWithoutTheFlagVisible(): void
    {
        $em = $this->createStub(EntityManagerInterface::class);
        $blocks = new BlockDataImporter($em, $this->createStub(FormBlockDependencyRegistry::class), $this->createStub(ValidatorInterface::class))->buildBlocks([
            ['kind' => 'text', 'position' => 0],
        ], null);

        $this->assertFalse($blocks[0]->isHidden());
    }

    public function testBuildBlocksRecursesIntoNestedContainerSlotsTwoLevelsDeep(): void
    {
        $em = $this->createStub(EntityManagerInterface::class);
        $blocks = new BlockDataImporter($em, $this->createStub(FormBlockDependencyRegistry::class), $this->createStub(ValidatorInterface::class))->buildBlocks([[
            'kind' => 'flex_columns',
            'position' => 0,
            'data' => [],
            'slots' => [[
                'kind' => 'flex_columns',
                'position' => 0,
                'data' => [],
                'slots' => [[
                    'kind' => 'text',
                    'position' => 0,
                    'data' => ['content' => 'deep'],
                ]],
            ]],
        ]], null);

        $middle = $blocks[0]->getSlots()->first();
        $this->assertSame('flex_columns', $middle->getKind());

        $innermost = $middle->getSlots()->first();
        $this->assertSame('text', $innermost->getKind());
        $this->assertSame(['content' => 'deep'], $innermost->getData());
        $this->assertCount(0, $innermost->getSlots());
    }

    public function testBuildBlocksAttachesMediaBuiltFromEachBlocksMediasEntry(): void
    {
        $em = $this->createStub(EntityManagerInterface::class);
        $blocks = new BlockDataImporter($em, $this->createStub(FormBlockDependencyRegistry::class), $this->createStub(ValidatorInterface::class))->buildBlocks([[
            'kind' => 'image',
            'position' => 0,
            'data' => [],
            'medias' => [[
                'role' => 'illustration',
                'name' => 'rapport-annuel',
                'alt' => 'A photo',
                'position' => 0,
            ]],
        ]], null);

        $this->assertCount(1, $blocks[0]->getMedias());
        $this->assertSame('illustration', $blocks[0]->getMedias()->first()->getRole());
        $this->assertSame('rapport-annuel', $blocks[0]->getMedias()->first()->getName());
        $this->assertSame('A photo', $blocks[0]->getMedias()->first()->getAlt());
    }

    public function testBuildMediaSetsFileFromTheExtractedZipWhenFilesDirAndFileArePresent(): void
    {
        $filesDir = sys_get_temp_dir() . '/block_data_importer_test_' . bin2hex(random_bytes(4));
        mkdir($filesDir . '/files', 0777, true);
        file_put_contents($filesDir . '/files/photo.jpg', 'fake-image-bytes');

        $em = $this->createStub(EntityManagerInterface::class);
        $media = new BlockDataImporter($em, $this->createStub(FormBlockDependencyRegistry::class), $this->createStub(ValidatorInterface::class))->buildMedia([
            'role' => 'illustration',
            'alt' => 'A photo',
            'position' => 0,
            'originalFilename' => 'photo.jpg',
            'file' => 'files/photo.jpg',
        ], $filesDir);

        $file = $media->getFile();
        $this->assertNotNull($file);
        $this->assertSame($filesDir . '/files/photo.jpg', $file->getPathname());
        $this->assertSame('fake-image-bytes', file_get_contents($file->getPathname()));

        unlink($filesDir . '/files/photo.jpg');
        rmdir($filesDir . '/files');
        rmdir($filesDir);
    }

    public function testBuildMediaDoesNotSetFileWhenFilesDirIsNull(): void
    {
        $em = $this->createStub(EntityManagerInterface::class);
        $media = new BlockDataImporter($em, $this->createStub(FormBlockDependencyRegistry::class), $this->createStub(ValidatorInterface::class))->buildMedia([
            'role' => 'illustration',
            'originalFilename' => 'photo.jpg',
            'file' => 'files/photo.jpg',
        ], null);

        $this->assertNull($media->getFile());
    }

    public function testBuildMediaSetsImportedThumbnailPathFromTheExtractedZipWhenPresent(): void
    {
        $filesDir = sys_get_temp_dir() . '/block_data_importer_test_' . bin2hex(random_bytes(4));
        mkdir($filesDir . '/files', 0777, true);
        file_put_contents($filesDir . '/files/photo.pdf', 'fake-pdf-bytes');
        file_put_contents($filesDir . '/files/photo.webp', 'fake-webp-bytes');

        $em = $this->createStub(EntityManagerInterface::class);
        $media = new BlockDataImporter($em, $this->createStub(FormBlockDependencyRegistry::class), $this->createStub(ValidatorInterface::class))->buildMedia([
            'role' => 'illustration',
            'originalFilename' => 'photo.pdf',
            'file' => 'files/photo.pdf',
            'thumbnail' => 'files/photo.webp',
        ], $filesDir);

        $this->assertSame($filesDir . '/files/photo.webp', $media->getImportedThumbnailPath());

        unlink($filesDir . '/files/photo.pdf');
        unlink($filesDir . '/files/photo.webp');
        rmdir($filesDir . '/files');
        rmdir($filesDir);
    }

    public function testBuildMediaDoesNotSetImportedThumbnailPathWhenAbsentFromTheExportedData(): void
    {
        $filesDir = sys_get_temp_dir() . '/block_data_importer_test_' . bin2hex(random_bytes(4));
        mkdir($filesDir . '/files', 0777, true);
        file_put_contents($filesDir . '/files/photo.jpg', 'fake-image-bytes');

        $em = $this->createStub(EntityManagerInterface::class);
        $media = new BlockDataImporter($em, $this->createStub(FormBlockDependencyRegistry::class), $this->createStub(ValidatorInterface::class))->buildMedia([
            'role' => 'illustration',
            'originalFilename' => 'photo.jpg',
            'file' => 'files/photo.jpg',
        ], $filesDir);

        $this->assertNull($media->getImportedThumbnailPath());

        unlink($filesDir . '/files/photo.jpg');
        rmdir($filesDir . '/files');
        rmdir($filesDir);
    }

    // Marked before FixedIconFormat runs on it: the validator lets through, unchecked, any media that is not an og-image
    public function testBuildOgImageMarksTheMediaBeforeValidatingIt(): void
    {
        $validator = $this->createMock(ValidatorInterface::class);
        $validator->expects($this->once())
            ->method('validate')
            ->with($this->callback(static fn (Media $media): bool => $media->isOgImage()), $this->isInstanceOf(FixedIconFormat::class))
            ->willReturn(new ConstraintViolationList());

        $ogImage = new BlockDataImporter($this->createStub(EntityManagerInterface::class), $this->createStub(FormBlockDependencyRegistry::class), $validator)->buildOgImage(['alt' => 'Share'], null);

        $this->assertNotNull($ogImage);
        $this->assertTrue($ogImage->isOgImage());
    }

    // A file the SVG conversion can't handle is refused, the caller keeping the image it already has
    public function testBuildOgImageRefusesAFileTheConversionCannotHandle(): void
    {
        $validator = $this->createStub(ValidatorInterface::class);
        $validator->method('validate')->willReturn(new ConstraintViolationList([new ConstraintViolation('refused', null, [], null, 'file', null)]));

        $this->assertNull(new BlockDataImporter($this->createStub(EntityManagerInterface::class), $this->createStub(FormBlockDependencyRegistry::class), $validator)->buildOgImage(['alt' => 'Share'], null));
    }

    // Put back where its translation says, the row carrying the path and the archive the bytes - and never outside public/ nor under a name the media's own file doesn't give, whatever the archive claims
    public function testBuildMediaPutsTheFileOfAnotherLanguageBackWhereItsTranslationSays(): void
    {
        $root = sys_get_temp_dir() . '/block_data_importer_test_' . bin2hex(random_bytes(4));
        mkdir($root . '/archive/files', 0777, true);
        file_put_contents($root . '/archive/files/ab_hero-en.webp', 'fake-en-bytes');
        $importer = new BlockDataImporter($this->createStub(EntityManagerInterface::class), $this->createStub(FormBlockDependencyRegistry::class), $this->createStub(ValidatorInterface::class), null, $root);

        $importer->buildMedia([
            'originalFilename' => 'hero.webp',
            'translations' => [
                'en' => ['filename' => 'public-medias/hero-en-1a2b3c4d.webp'],
                'es' => ['filename' => '../hero-es-1a2b3c4d.webp'],
                'fr' => ['filename' => 'index.php'],
                'de' => ['filename' => 'public-medias/other-de-1a2b3c4d.webp'],
            ],
            'translatedFiles' => ['en' => 'files/ab_hero-en.webp', 'es' => 'files/ab_hero-en.webp', 'fr' => 'files/ab_hero-en.webp', 'de' => 'files/ab_hero-en.webp'],
        ], $root . '/archive');

        $this->assertStringEqualsFile($root . '/public/public-medias/hero-en-1a2b3c4d.webp', 'fake-en-bytes');
        $this->assertFileDoesNotExist($root . '/hero-es-1a2b3c4d.webp');
        $this->assertFileDoesNotExist($root . '/public/index.php');
        $this->assertFileDoesNotExist($root . '/public/public-medias/other-de-1a2b3c4d.webp');

        unlink($root . '/public/public-medias/hero-en-1a2b3c4d.webp');
        rmdir($root . '/public/public-medias');
        rmdir($root . '/public');
        unlink($root . '/archive/files/ab_hero-en.webp');
        rmdir($root . '/archive/files');
        rmdir($root . '/archive');
        rmdir($root);
    }

    // An archive's SVG in another language is written without its scripts, and one that does not parse is not written
    public function testBuildMediaSanitizesTheSvgOfAnotherLanguage(): void
    {
        $root = sys_get_temp_dir() . '/block_data_importer_test_' . bin2hex(random_bytes(4));
        mkdir($root . '/archive/files', 0777, true);
        file_put_contents($root . '/archive/files/en.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script><circle r="4"/></svg>');
        file_put_contents($root . '/archive/files/es.svg', 'no markup');
        $importer = new BlockDataImporter($this->createStub(EntityManagerInterface::class), $this->createStub(FormBlockDependencyRegistry::class), $this->createStub(ValidatorInterface::class), null, $root);

        $importer->buildMedia([
            'originalFilename' => 'logo.svg',
            'translations' => ['en' => ['filename' => 'medias/logo-en-1a2b3c4d.svg'], 'es' => ['filename' => 'medias/logo-es-1a2b3c4d.svg']],
            'translatedFiles' => ['en' => 'files/en.svg', 'es' => 'files/es.svg'],
        ], $root . '/archive');

        $written = (string) file_get_contents($root . '/public/medias/logo-en-1a2b3c4d.svg');
        $this->assertStringContainsString('<circle', $written);
        $this->assertStringNotContainsString('alert', $written);
        $this->assertFileDoesNotExist($root . '/public/medias/logo-es-1a2b3c4d.svg');

        new Filesystem()->remove($root);
    }

    // The manifest is untrusted: a file, a thumbnail or another language's file named outside the extracted folder is never picked up, and the archive's own copy is never removed by Vich
    public function testBuildMediaIgnoresEveryPathLeavingTheArchive(): void
    {
        $root = sys_get_temp_dir() . '/block_data_importer_test_' . bin2hex(random_bytes(4));
        mkdir($root . '/archive/files', 0777, true);
        file_put_contents($root . '/.env.local', 'APP_SECRET=x');
        file_put_contents($root . '/archive/files/photo.pdf', 'pdf');
        $importer = new BlockDataImporter($this->createStub(EntityManagerInterface::class), $this->createStub(FormBlockDependencyRegistry::class), $this->createStub(ValidatorInterface::class), null, $root);

        $media = $importer->buildMedia([
            'originalFilename' => 'hero.webp',
            'file' => '../.env.local',
            'thumbnail' => $root . '/.env.local',
            'translations' => ['en' => ['filename' => 'public-medias/hero-en-1a2b3c4d.webp']],
            'translatedFiles' => ['en' => '../.env.local'],
        ], $root . '/archive');
        $kept = $importer->buildMedia(['file' => 'files/photo.pdf'], $root . '/archive')->getFile();

        $this->assertNull($media->getFile());
        $this->assertNull($media->getImportedThumbnailPath());
        $this->assertFileDoesNotExist($root . '/public/public-medias/hero-en-1a2b3c4d.webp');
        $this->assertInstanceOf(ReplacingFile::class, $kept);
        $this->assertFalse($kept->isRemoveReplacedFile());
        $this->assertFalse($kept->isRemoveReplacedFileOnError());

        new Filesystem()->remove($root);
    }

    // An avif is refused at the import as at the upload: the media comes in without its file, as one missing from the archive does
    public function testBuildMediaLeavesAnAvifOut(): void
    {
        $root = sys_get_temp_dir() . '/block_data_importer_test_' . bin2hex(random_bytes(4));
        mkdir($root . '/files', 0777, true);
        file_put_contents($root . '/files/photo.jpg', "\x00\x00\x00\x1cftypavif\x00\x00\x00\x00avifmif1miaf");
        $importer = new BlockDataImporter($this->createStub(EntityManagerInterface::class), $this->createStub(FormBlockDependencyRegistry::class), $this->createStub(ValidatorInterface::class));

        $this->assertNull($importer->buildMedia(['file' => 'files/photo.jpg'], $root)->getFile());

        new Filesystem()->remove($root);
    }

    // A members-only document comes back members-only, an archive written before the flag was exported landing public
    public function testBuildMediaRestoresTheMembersOnlyFlag(): void
    {
        $importer = new BlockDataImporter($this->createStub(EntityManagerInterface::class), $this->createStub(FormBlockDependencyRegistry::class), $this->createStub(ValidatorInterface::class));

        $membersOnly = $importer->buildMedia(['membersOnly' => true], null)->setFilename('report.pdf');
        $legacy = $importer->buildMedia([], null)->setFilename('report.pdf');

        $this->assertTrue($membersOnly->isMembersOnly());
        $this->assertFalse($legacy->isMembersOnly());
    }
}
