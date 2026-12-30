<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\OptionsResolver\OptionsResolver;

// Single entrance effect played on scroll (animate-scroll.js), only one-shot classes since looping ones belong elsewhere
class AnimationChoiceType extends AbstractType
{
    public const CHOICES = [
        'label.animation_fade_in' => 'fade-in',
        'label.animation_fade_in_bottom' => 'fade-in-bottom',
        'label.animation_fade_in_top' => 'fade-in-top',
        'label.animation_fade_in_left' => 'fade-in-left',
        'label.animation_fade_in_right' => 'fade-in-right',
        'label.animation_slide_in_left' => 'slide-in-left',
        'label.animation_slide_in_right' => 'slide-in-right',
        'label.animation_zoom_in' => 'zoom-in',
    ];

    #[\Override]
    public function getParent(): string
    {
        return ChoiceType::class;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'label' => 'label.animation',
            'help' => 'label.animation_help',
            'choices' => self::CHOICES,
            'multiple' => false,
            'expanded' => false,
            'required' => false,
            'placeholder' => 'label.animation_none',
            'translation_domain' => 'ui',
        ]);
    }
}
