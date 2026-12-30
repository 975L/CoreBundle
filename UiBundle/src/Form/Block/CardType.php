<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Form\Block;

use c975L\UiBundle\Form\BlockAccentChoiceType;
use c975L\UiBundle\Form\BlockCardSizeChoiceType;
use c975L\UiBundle\Form\BlockClassChoiceType;
use c975L\UiBundle\Form\BlockRadiusChoiceType;
use c975L\UiBundle\Form\BlockShadowChoiceType;
use c975L\UiBundle\Form\LinkTargetType;
use c975L\UiBundle\Form\TrixEditorType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;

class CardType extends AbstractBlockType
{
    use HasCssClassesFieldTrait;

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('id', TextType::class, [
                'label' => 'label.identifier',
                'required' => false,
            ])
            ->add('title', TextType::class, [
                'label' => 'label.title',
                'required' => false,
            ])
            ->add('level', ChoiceType::class, [
                'label' => 'label.title_level',
                'choices' => [
                    'h2' => 'h2',
                    'h3' => 'h3',
                    'h4' => 'h4',
                ],
            ])
            ->add('content', TrixEditorType::class, [
                'label' => 'label.content',
            ])
            // Optional teaser fields giving an image and button card; adjacent cards are auto-wrapped in a ".cards" row
            ->add('url', LinkTargetType::class, [
                'label' => 'label.url',
                'required' => false,
            ])
            ->add('target', ChoiceType::class, [
                'label' => 'label.target',
                'required' => false,
                'choices' => [
                    'label.same_window' => '',
                    'label.new_tab' => '_blank',
                ],
            ])
            ->add('buttonLabel', TextType::class, [
                'label' => 'label.button_label',
                'help' => 'label.button_label_help',
                'required' => false,
            ])
            // The card's surface, shared with the flip card so one design decision reads the same on a row mixing the two kinds
            ->add('size', BlockCardSizeChoiceType::class)
            ->add('radius', BlockRadiusChoiceType::class)
            ->add('shadow', BlockShadowChoiceType::class)
            ->add('class', BlockClassChoiceType::class)
            ->add('accent', BlockAccentChoiceType::class);

        // The card's palette class for the consuming site's own scopes, which no closed list in the bundle could hold
        $this->addCssClassesField($builder);
    }
}
