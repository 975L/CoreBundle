<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Service;

use c975L\ConfigBundle\Service\SiteLocales;
use c975L\UiBundle\Entity\Block;
use c975L\UiBundle\Entity\Media;
use c975L\UiBundle\Repository\TranslationRepository;
use c975L\UiBundle\Service\ContentTranslator;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

class ContentTranslatorTest extends TestCase
{
    private function createRequestStack(string $locale): RequestStack
    {
        $request = Request::create('/');
        $request->setLocale($locale);

        return new RequestStack([$request]);
    }

    // What the table holds, owner id => field => value
    /** @param array<int, array<string, string|null>> $values */
    private function createRepository(array $values = []): TranslationRepository
    {
        $repository = $this->createStub(TranslationRepository::class);
        $repository->method('findValues')->willReturnCallback(
            static fn (string $ownerType, array $ownerIds, string $locale) => array_intersect_key($values, array_flip($ownerIds))
        );

        return $repository;
    }

    // The same, when the test counts the queries rather than reading what they give back
    private function createCountingRepository(array $values = []): TranslationRepository & MockObject
    {
        $repository = $this->createMock(TranslationRepository::class);
        $repository->method('findValues')->willReturnCallback(
            static fn (string $ownerType, array $ownerIds, string $locale) => array_intersect_key($values, array_flip($ownerIds))
        );

        return $repository;
    }

    /**
     * @param list<string> $enabledLocales
     */
    private function createTranslator(TranslationRepository $repository, array $enabledLocales, string $locale = 'en'): ContentTranslator
    {
        return new ContentTranslator(
            $repository,
            $this->createStub(EntityManagerInterface::class),
            $this->createRequestStack($locale),
            new SiteLocales($enabledLocales, 'fr'),
        );
    }

    // A text is offered between brackets, a link as it is since a url field refuses it bracketed, and either one sent back unchanged is no translation
    public function testALinkIsOfferedAsItIsAndKeptWhenSentBackUnchanged(): void
    {
        $this->assertSame('[item-1]', ContentTranslator::prompt('item-1'));
        $this->assertSame('https://example.com/item-1', ContentTranslator::prompt('https://example.com/item-1'));
        $this->assertTrue(ContentTranslator::untouched('https://example.com/item-1', 'https://example.com/item-1'));
        $this->assertFalse(ContentTranslator::untouched('https://example.com/item-2', 'https://example.com/item-1'));
        $this->assertNull(ContentTranslator::prompt(''));
    }

    // A web link counts as one, protocol-relative too, any other scheme being words
    public function testOnlyAWebLinkIsALink(): void
    {
        $this->assertTrue(ContentTranslator::isLink('//example.com/item-1'));
        $this->assertSame('//example.com/item-1', ContentTranslator::prompt('//example.com/item-1'));
        $this->assertFalse(ContentTranslator::isLink('javascript://%0Aalert(1)'));
        $this->assertFalse(ContentTranslator::isLink('item-1'));
        $this->assertFalse(ContentTranslator::isLink(null));
    }

    // The no-regression contract: a site that has not declared several languages never reads this table, and renders what it always rendered
    public function testASiteWithOneLocaleReadsNothingAndChangesNothing(): void
    {
        $repository = $this->createCountingRepository([7 => ['title' => 'Workshops']]);
        $repository->expects($this->never())->method('findValues');

        $translator = $this->createTranslator($repository, ['fr'], 'fr');

        $this->assertFalse($translator->isActive());
        $this->assertSame(['title' => 'Nos ateliers'], $translator->translate('ui_block', 7, ['title' => 'Nos ateliers'], ['title']));
    }

    // The language the content is written in is never translated: it is the one holding the text, and it plays the part of the msgid
    public function testTheDefaultLanguageIsNeverLookedUp(): void
    {
        $repository = $this->createCountingRepository([7 => ['title' => 'Workshops']]);
        $repository->expects($this->never())->method('findValues');

        $translator = $this->createTranslator($repository, ['fr', 'en'], 'fr');

        $this->assertSame(['title' => 'Nos ateliers'], $translator->translate('ui_block', 7, ['title' => 'Nos ateliers'], ['title']));
    }

    public function testATranslatedFieldIsLaidOverTheOneWrittenInTheBackOffice(): void
    {
        $translator = $this->createTranslator($this->createRepository([7 => ['title' => 'Workshops']]), ['fr', 'en']);

        $values = $translator->translate('ui_block', 7, ['title' => 'Nos ateliers', 'content' => 'Un par mois'], ['title', 'content']);

        $this->assertSame('Workshops', $values['title']);
        // A field nobody translated keeps its text, rather than leaving a hole in the page
        $this->assertSame('Un par mois', $values['content']);
    }

    // An entry opened then left blank does not make the page's title disappear
    public function testAnEmptyTranslationDoesNotWipeTheOriginal(): void
    {
        $translator = $this->createTranslator($this->createRepository([7 => ['title' => '', 'content' => null]]), ['fr', 'en']);

        $values = $translator->translate('ui_block', 7, ['title' => 'Nos ateliers', 'content' => 'Un par mois'], ['title', 'content']);

        $this->assertSame(['title' => 'Nos ateliers', 'content' => 'Un par mois'], $values);
    }

    // What is not declared translatable is not, even if the table holds a value for it: a css class name or an icon name has no business there
    public function testAFieldTheKindDoesNotDeclareIsLeftAlone(): void
    {
        $translator = $this->createTranslator($this->createRepository([7 => ['cssClasses' => 'text-danger']]), ['fr', 'en']);

        $values = $translator->translate('ui_block', 7, ['cssClasses' => 'text-muted'], ['title']);

        $this->assertSame(['cssClasses' => 'text-muted'], $values);
    }

    // A block never persisted has no id, so nothing to hang a translation on
    public function testABlockWithNoIdIsLeftAlone(): void
    {
        $repository = $this->createCountingRepository();
        $repository->expects($this->never())->method('findValues');

        $translator = $this->createTranslator($repository, ['fr', 'en']);

        $this->assertSame(['title' => 'Sans id'], $translator->translate('ui_block', null, ['title' => 'Sans id'], ['title']));
    }

    // One query per page and not per block: once the page is read, each block helps itself to what is already there
    public function testAWholePageCostsOneQuery(): void
    {
        $repository = $this->createCountingRepository([7 => ['title' => 'Workshops']]);
        $repository->expects($this->once())->method('findValues');

        $translator = $this->createTranslator($repository, ['fr', 'en']);
        $translator->preload('ui_block', [7, 8, 9]);

        $this->assertSame('Workshops', $translator->translate('ui_block', 7, ['title' => 'Nos ateliers'], ['title'])['title']);
        $this->assertSame('Rien', $translator->translate('ui_block', 8, ['title' => 'Rien'], ['title'])['title']);
        $this->assertSame('Rien non plus', $translator->translate('ui_block', 9, ['title' => 'Rien non plus'], ['title'])['title']);
    }

    // Owners announced ahead cost nothing while nothing is read, then ride along the first query of their type: a run of blocks all cached asks nothing, one missing the cache reads the whole run
    public function testDeferredOwnersRideAlongTheFirstQuery(): void
    {
        $repository = $this->createCountingRepository([8 => ['title' => 'Footer']]);
        $repository->expects($this->once())->method('findValues')->with('ui_block', [7, 8, 9], 'en');

        $translator = $this->createTranslator($repository, ['fr', 'en']);
        $translator->defer('ui_block', [8, 9]);
        $translator->defer('ui_media', [8]);
        $translator->preload('ui_block', [7]);

        $this->assertSame('Footer', $translator->translate('ui_block', 8, ['title' => 'Pied'], ['title'])['title']);
        $this->assertSame('Rien', $translator->translate('ui_block', 9, ['title' => 'Rien'], ['title'])['title']);
    }

    // A language screen reads block by block: a container's slots help themselves to what its root has already read
    public function testALanguageScreenReadsTheWholeTreeInOneQuery(): void
    {
        $repository = $this->createCountingRepository([7 => ['title' => 'Workshops']]);
        $repository->expects($this->once())->method('findValues');

        $translator = $this->createTranslator($repository, ['fr', 'en']);
        $translator->preload('ui_block', [7, 8], 'en');

        $this->assertSame(['title' => 'Workshops'], $translator->values('ui_block', 7, 'en'));
        $this->assertSame([], $translator->values('ui_block', 8, 'en'));
    }

    // What a page is about to render, read ahead in two queries: its blocks and their slots in one, every media hanging from any of them in the other
    public function testAPageReadsItsBlocksAndAllTheirMediasInTwoQueries(): void
    {
        $asked = [];
        $repository = $this->createMock(TranslationRepository::class);
        $repository->expects($this->exactly(2))->method('findValues')->willReturnCallback(
            static function (string $ownerType, array $ownerIds, string $locale) use (&$asked): array {
                $asked[$ownerType] = array_values($ownerIds);

                return [];
            }
        );

        $container = $this->createBlockWithId(7);
        $container->addMedia($this->createMediaWithId(21));
        $slot = $this->createBlockWithId(8);
        $slot->addMedia($this->createMediaWithId(22));
        $container->addSlot($slot);

        $this->createTranslator($repository, ['fr', 'en'])->preloadBlocks([$container]);

        $this->assertSame([7, 8], $asked['ui_block']);
        $this->assertSame([21, 22], $asked['ui_media'], 'A slot\'s own medias are read with the root\'s, not by a query of their own.');
    }

    // A page holding no media at all asks nothing of the media table
    public function testAPageWithoutAMediaAsksTheMediaTableNothing(): void
    {
        $asked = [];
        $repository = $this->createStub(TranslationRepository::class);
        $repository->method('findValues')->willReturnCallback(
            static function (string $ownerType, array $ownerIds, string $locale) use (&$asked): array {
                $asked[] = $ownerType;

                return [];
            }
        );

        $this->createTranslator($repository, ['fr', 'en'])->preloadBlocks([$this->createBlockWithId(7)]);

        $this->assertSame(['ui_block'], $asked);
    }

    // A Messenger worker lives across messages, the texts changed elsewhere in between being read again
    public function testAResetReadsTheTextsAgain(): void
    {
        $repository = $this->createStub(TranslationRepository::class);
        $repository->method('findValues')->willReturnOnConsecutiveCalls([1 => ['title' => 'item-1']], [1 => ['title' => 'item-2']]);
        $translator = $this->createTranslator($repository, ['fr', 'en']);
        $translator->stage('ui_block', 1, 'en', ['title' => 'item-3']);

        $this->assertSame(['title' => 'item-1'], $translator->translate('ui_block', 1, ['title' => 'catalog'], ['title']));

        $translator->reset();

        $this->assertSame(['title' => 'item-2'], $translator->translate('ui_block', 1, ['title' => 'catalog'], ['title']));
        $this->assertSame([], $translator->takePending());
    }

    private function createBlockWithId(int $id): Block
    {
        $block = new Block();
        new \ReflectionProperty(Block::class, 'id')->setValue($block, $id);

        return $block;
    }

    private function createMediaWithId(int $id): Media
    {
        $media = new Media();
        new \ReflectionProperty(Media::class, 'id')->setValue($media, $id);

        return $media;
    }

    // The languages a translation screen offers: every declared one, save the language the content is written in
    public function testTheLanguagesOfferedForWritingLeaveOutTheDefaultOne(): void
    {
        $translator = $this->createTranslator($this->createRepository(), ['fr', 'en', 'es']);

        $this->assertSame(['en', 'es'], $translator->getTranslatableLocales());
    }

    // A form cannot write these itself: its POST_SUBMIT fires before the root form is validated, so what it hands over waits for the flush that saves its owner (see TranslationWriteListener)
    public function testWhatAFormStagesIsHandedBackToWhoeverWritesIt(): void
    {
        $translator = $this->createTranslator($this->createRepository(), ['fr', 'es']);

        $translator->stage('ui_block', 7, 'es', ['title' => 'Hola']);

        $this->assertSame([['ui_block', 7, 'es', ['title' => 'Hola']]], $translator->takePending());
    }

    // Emptied on the way out, so a second flush in the same request writes nothing twice
    public function testWhatHasBeenTakenIsNotHandedBackAgain(): void
    {
        $translator = $this->createTranslator($this->createRepository(), ['fr', 'es']);

        $translator->stage('ui_block', 7, 'es', ['title' => 'Hola']);
        $translator->takePending();

        $this->assertSame([], $translator->takePending());
    }
}
