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
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;

class BannerTitleType extends AbstractBlockType
{
    // Banner minimum height in three --banner-title-height-* steps, as a free length forces a <style> element invalid outside <head>
    public const HEIGHT_CHOICES = [
        'label.banner_height_small' => 'small',
        'label.banner_height_medium' => 'medium',
        'label.banner_height_large' => 'large',
    ];

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                'label' => 'label.title',
            ])
            ->add('level', ChoiceType::class, [
                'label' => 'label.title_level',
                'choices' => [
                    'h1' => 'h1',
                    'h2' => 'h2',
                    'h3' => 'h3',
                ],
            ])
            ->add('height', ChoiceType::class, [
                'label' => 'label.height',
                'help' => 'label.banner_height_help',
                'choices' => self::HEIGHT_CHOICES,
                // Empty is the placeholder, not a choice: an unset value keeps the floor the stylesheet sets, which is what every banner rendered before this field existed already stood at
                'placeholder' => 'label.banner_height_auto',
                'required' => false,
            ]);
    }
}
