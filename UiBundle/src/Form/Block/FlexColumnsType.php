<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Form\Block;

use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\FormBuilderInterface;

// The "data" sub-form of the "flex_columns" container kind - see AbstractSectionHeadContainerType
class FlexColumnsType extends AbstractSectionHeadContainerType
{
    use HasBackgroundFieldTrait;

    // ".flex-columns--{alignment}" modifiers; "top" is the default and writes no class, so older rows render unchanged
    public const VERTICAL_ALIGNMENTS = ['top', 'middle', 'bottom'];

    #[\Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        parent::buildForm($builder, $options);

        // A container is a section itself, so a row of columns can be painted without an extra wrapper
        $this->addBackgroundField($builder);

        // Vertical alignment of columns, top by default, centering suiting a long column paired with a short one
        $builder->add('verticalAlign', ChoiceType::class, [
            'label' => 'label.vertical_align',
            'help' => 'label.vertical_align_help',
            'choices' => array_combine(
                array_map(static fn (string $alignment): string => 'label.vertical_align_' . $alignment, self::VERTICAL_ALIGNMENTS),
                self::VERTICAL_ALIGNMENTS
            ),
            // No placeholder, same as the other stored-choice fields: an unset value has to keep meaning "top"
            'placeholder' => false,
        ]);
    }
}
