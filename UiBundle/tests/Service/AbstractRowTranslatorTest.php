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
use c975L\UiBundle\Contract\TranslatedRowInterface;
use c975L\UiBundle\Service\AbstractRowTranslator;
use c975L\UiBundle\Service\ContentTranslator;
use PHPUnit\Framework\TestCase;

class AbstractRowTranslatorTest extends TestCase
{
    // A site declaring a single language reads nothing at all, the collection itself being left alone
    public function testNothingIsReadOnASingleLanguageSite(): void
    {
        $contentTranslator = $this->createMock(ContentTranslator::class);
        $contentTranslator->method('isActive')->willReturn(false);
        $contentTranslator->expects($this->never())->method('preload');
        $contentTranslator->expects($this->never())->method('translate');

        $this->translator($contentTranslator)->apply((static function (): \Generator {
            throw new \LogicException('The collection was read.');
            yield;
        })());
    }

    // What the language being read says is laid over the row, a row never saved being passed over
    public function testTheTranslationIsLaidOverEachSavedRow(): void
    {
        $contentTranslator = $this->active();
        $contentTranslator->method('translate')->willReturn(['title' => 'Lake']);
        $saved = $this->row(12);
        $new = $this->row(null);

        $this->translator($contentTranslator)->apply(new \ArrayIterator([$saved, $new]));

        $this->assertSame(['title' => 'Lake'], $saved->translated);
        $this->assertNull($new->translated);
    }

    // One query per kind of row rather than one per row
    public function testEachKindIsReadAheadOnce(): void
    {
        $preloaded = [];
        $contentTranslator = $this->active();
        $contentTranslator->method('preload')->willReturnCallback(static function (string $owner, array $ids, ?string $locale) use (&$preloaded): void {
            $preloaded[] = [$owner, $ids, $locale];
        });

        $this->translator($contentTranslator)->preloadEveryLanguage([$this->row(12), $this->row(13), $this->row(4, 'category'), $this->row(null)]);

        $this->assertSame([['item', [12, 13], 'en'], ['category', [4], 'en']], $preloaded);
    }

    // A row exists in a language once its name is written there, its own language always included
    public function testARowExistsInTheLanguagesItsNameWasWrittenIn(): void
    {
        $named = $this->active();
        $named->method('values')->willReturn(['title' => 'Lake']);
        $described = $this->active();
        $described->method('values')->willReturn(['description' => 'Mist', 'title' => '']);

        $this->assertSame(['fr', 'en'], $this->translator($named)->translatedLocales($this->row(12)));
        $this->assertSame(['fr'], $this->translator($described)->translatedLocales($this->row(12)));
        $this->assertSame(['fr'], $this->translator($named)->translatedLocales($this->row(null)));
    }

    // A language screen offers what is already written, or the source between brackets
    public function testTheSourceIsOfferedBetweenBracketsWhereNothingIsWritten(): void
    {
        $contentTranslator = $this->active();
        $contentTranslator->method('all')->willReturn(['en' => ['title' => 'Lake']]);

        $this->assertSame(['title' => 'Lake', 'description' => '[description source]'], $this->translator($contentTranslator)->promptValues($this->row(12), 'en'));
    }

    // A field handed back as it was offered was not translated, one absent from the form is left out, and one the row does not translate never gets in
    public function testOnlyWhatWasTranslatedIsStaged(): void
    {
        $contentTranslator = $this->createMock(ContentTranslator::class);
        $contentTranslator->expects($this->once())->method('stage')->with('item', 12, 'en', ['description' => null]);

        $translator = $this->translator($contentTranslator);
        $translator->stage($this->row(12), 'en', ['description' => '[description source]', 'price' => '12']);
        $translator->stage($this->row(12), 'en', ['price' => '12']);
        $translator->stage($this->row(null), 'en', ['title' => 'Lake']);
    }

    // A row never saved has no id to hang a translation on
    public function testOnlyASavedRowIsStored(): void
    {
        $contentTranslator = $this->createMock(ContentTranslator::class);
        $contentTranslator->expects($this->once())->method('store')->with('item', 12, 'en', ['title' => 'Lake']);

        $this->translator($contentTranslator)->store($this->row(12), 'en', ['title' => 'Lake']);
        $this->translator($contentTranslator)->store($this->row(null), 'en', ['title' => 'Lake']);
        $this->assertSame([], $this->translator($contentTranslator)->all($this->row(null)));
    }

    // A translator of a site speaking one more language than its own
    private function active(): ContentTranslator
    {
        $contentTranslator = $this->createStub(ContentTranslator::class);
        $contentTranslator->method('isActive')->willReturn(true);
        $contentTranslator->method('getTranslatableLocales')->willReturn(['en']);

        return $contentTranslator;
    }

    // What a bundle writes: the owner type of its rows and the fields they translate
    private function translator(ContentTranslator $contentTranslator): AbstractRowTranslator
    {
        return new class ($contentTranslator, new SiteLocales(['fr', 'en'], 'fr')) extends AbstractRowTranslator {
            // Each kind of row under its own name
            public function owner(TranslatedRowInterface $row): string
            {
                return $row->kind;
            }

            // The same two fields for every kind
            public function fields(TranslatedRowInterface $row): array
            {
                return ['title', 'description'];
            }
        };
    }

    // A row of the given kind, recording what was laid over it
    private function row(?int $id, string $kind = 'item'): TranslatedRowInterface
    {
        return new class ($id, $kind) implements TranslatedRowInterface {
            public ?array $translated = null;

            // Holds what identifies the row
            public function __construct(private readonly ?int $id, public readonly string $kind)
            {
            }

            // Null on a row never saved
            public function getId(): ?int
            {
                return $this->id;
            }

            // Records the translation laid over the row
            public function setTranslated(array $translated): void
            {
                $this->translated = $translated;
            }

            // The text the row was written with
            public function getUntranslated(string $field): string
            {
                return $field . ' source';
            }
        };
    }
}
