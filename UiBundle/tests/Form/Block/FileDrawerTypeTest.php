<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Form\Block;

use c975L\UiBundle\Form\Block\FileDrawerType;
use c975L\UiBundle\Service\BlockAnchorSlugger;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\String\Slugger\AsciiSlugger;
use Symfony\Component\Validator\Constraints\Regex;

class FileDrawerTypeTest extends TestCase
{
    // The fields the type adds, by name
    private function addedFields(): array
    {
        $added = [];
        $builder = $this->createStub(FormBuilderInterface::class);
        $builder->method('add')->willReturnCallback(function (string $name, ?string $type = null, array $options = []) use (&$added, $builder) {
            $added[$name] = ['type' => $type, 'options' => $options];

            return $builder;
        });
        new FileDrawerType(new BlockAnchorSlugger(new AsciiSlugger()))->buildForm($builder, []);

        return $added;
    }

    // The data an existing drawer holds keeps its keys, plus the anchor every section offers
    public function testTheDrawerHoldsItsFilesTheNameToRenameAndItsDate(): void
    {
        $this->assertSame(['anchor', 'title', 'instructions', 'files', 'name', 'date'], array_keys($this->addedFields()));
    }

    // The game checks the extension is kept and the date leads the new name: a name without extension or a date written otherwise could never be solved
    public function testTheNameHasAnExtensionAndTheDateIsWrittenYearFirst(): void
    {
        $added = $this->addedFields();
        $pattern = static fn (string $field): string => array_values(array_filter($added[$field]['options']['constraints'], static fn (object $constraint): bool => $constraint instanceof Regex))[0]->pattern;

        $this->assertMatchesRegularExpression($pattern('name'), 'item 1.jpg');
        $this->assertDoesNotMatchRegularExpression($pattern('name'), 'item-1');
        $this->assertMatchesRegularExpression($pattern('date'), '2026-07-14');
        $this->assertDoesNotMatchRegularExpression($pattern('date'), '14/07/2026');
        $this->assertSame('label.file_drawer_date_placeholder', $added['date']['options']['attr']['placeholder']);
    }

    public function testConfigureOptionsDefaultsToNullDataClassAndUiTranslationDomain(): void
    {
        $resolver = new OptionsResolver();
        new FileDrawerType(new BlockAnchorSlugger(new AsciiSlugger()))->configureOptions($resolver);
        $options = $resolver->resolve();

        $this->assertNull($options['data_class']);
        $this->assertSame('ui', $options['translation_domain']);
    }
}
