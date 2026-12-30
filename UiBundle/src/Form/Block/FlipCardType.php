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
use c975L\UiBundle\Form\TrixEditorType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;

// Two-faced card with "back" fields, first media front and second back; no url fields since Trix already writes links
class FlipCardType extends AbstractBlockType
{
    // Slider ratios plus the ID-1 bank card format, added here so sliders never offer a ratio meaningless to them
    public const RATIO_CHOICES = SliderType::RATIO_CHOICES + ['label.ratio_credit_card' => 'credit-card'];

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('id', TextType::class, [
                'label' => 'label.identifier',
                'required' => false,
            ])
            // Consecutive fields sharing "data-block-fieldset" are grouped in one fieldset, telling the two faces apart
            ->add('title', TextType::class, [
                'label' => 'label.front_title',
                'required' => false,
                'row_attr' => ['data-block-fieldset' => 'label.face_front'],
            ])
            ->add('content', TrixEditorType::class, [
                'label' => 'label.front_content',
                'required' => false,
                'row_attr' => ['data-block-fieldset' => 'label.face_front'],
            ])
            ->add('backTitle', TextType::class, [
                'label' => 'label.back_title',
                'required' => false,
                'row_attr' => ['data-block-fieldset' => 'label.face_back'],
            ])
            ->add('backContent', TrixEditorType::class, [
                'label' => 'label.back_content',
                'required' => false,
                'row_attr' => ['data-block-fieldset' => 'label.face_back'],
            ])
            // One heading level for both faces, one card seen twice, hence placed outside either fieldset
            ->add('level', ChoiceType::class, [
                'label' => 'label.title_level',
                'choices' => [
                    'h2' => 'h2',
                    'h3' => 'h3',
                    'h4' => 'h4',
                ],
            ])
            // Reuses the slider's ratio list plus the card format, with its own help since here it is a floor, not an image crop
            ->add('ratio', ChoiceType::class, [
                'label' => 'label.ratio',
                'help' => 'label.flip_card_ratio_help',
                'choices' => self::RATIO_CHOICES,
            ])
            // Both faces at once, being the two sides of one object: the corner and the lift are what makes it that object, and a turn changing either would read as a swap rather than as a rotation
            ->add('size', BlockCardSizeChoiceType::class)
            ->add('radius', BlockRadiusChoiceType::class)
            ->add('shadow', BlockShadowChoiceType::class)
            ->add('class', BlockClassChoiceType::class)
            ->add('accent', BlockAccentChoiceType::class);
    }

    // Hoists the block's media field right after the named one, putting both images inside the front fieldset
    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        $view->vars['media_after'] = 'content';
    }
}
