<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Form\Block;

use c975L\UiBundle\Form\Block\MindMapBranchType;
use c975L\UiBundle\Form\Block\MindMapType;
use c975L\UiBundle\Service\BlockAnchorSlugger;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\String\Slugger\AsciiSlugger;
use Symfony\Component\Validator\Constraints\Count;
use Symfony\Component\Validator\Constraints\Length;

class MindMapTypeTest extends TestCase
{
    // The fields each type adds, by name
    private function addedFields(MindMapType | MindMapBranchType $type): array
    {
        $added = [];
        $builder = $this->createStub(FormBuilderInterface::class);
        $builder->method('add')->willReturnCallback(function (string $name, ?string $type = null, array $options = []) use (&$added, $builder) {
            $added[$name] = ['type' => $type, 'options' => $options];

            return $builder;
        });
        $type->buildForm($builder, []);

        return $added;
    }

    // The data an existing mind map holds keeps its keys: title, root and branches, plus the anchor every section offers
    public function testTheMapHoldsATitleACentreAndItsBranches(): void
    {
        $added = $this->addedFields(new MindMapType(new BlockAnchorSlugger(new AsciiSlugger())));

        $this->assertSame(['anchor', 'title', 'root', 'branches'], array_keys($added));
        $this->assertSame(CollectionType::class, $added['branches']['type']);
        $this->assertSame(MindMapBranchType::class, $added['branches']['options']['entry_type']);
        $this->assertTrue($added['branches']['options']['allow_add']);
        $this->assertTrue($added['branches']['options']['allow_delete']);
    }

    // The drawing holds one to eight branches and a centre short enough for its pill
    public function testTheBoundsAreThoseOfTheDrawing(): void
    {
        $added = $this->addedFields(new MindMapType(new BlockAnchorSlugger(new AsciiSlugger())));

        $count = array_values(array_filter($added['branches']['options']['constraints'], static fn (object $constraint): bool => $constraint instanceof Count))[0];
        $this->assertSame([1, 8], [$count->min, $count->max]);
        $length = array_values(array_filter($added['root']['options']['constraints'], static fn (object $constraint): bool => $constraint instanceof Length))[0];
        $this->assertSame(40, $length->max);
        $this->assertSame(40, $added['root']['options']['attr']['maxlength']);
    }

    // A branch is a label and its leaves, one per line
    public function testABranchIsALabelAndItsLeaves(): void
    {
        $added = $this->addedFields(new MindMapBranchType());

        $this->assertSame(TextType::class, $added['label']['type']);
        $this->assertSame(TextareaType::class, $added['leaves']['type']);
        $this->assertFalse($added['leaves']['options']['required']);
    }

    public function testConfigureOptionsDefaultsToNullDataClassAndUiTranslationDomain(): void
    {
        foreach ([new MindMapType(new BlockAnchorSlugger(new AsciiSlugger())), new MindMapBranchType()] as $type) {
            $resolver = new OptionsResolver();
            $type->configureOptions($resolver);
            $options = $resolver->resolve();

            $this->assertNull($options['data_class']);
            $this->assertSame('ui', $options['translation_domain']);
        }
    }
}
