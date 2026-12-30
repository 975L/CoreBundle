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

// Three --block-radius-* steps instead of a free length, which would put arbitrary CSS in the database
class BlockRadiusChoiceType extends AbstractType
{
    public const CHOICES = [
        'label.radius_none' => 'none',
        'label.radius_small' => 'small',
        'label.radius_medium' => 'medium',
        'label.radius_large' => 'large',
    ];

    #[\Override]
    public function getParent(): string
    {
        return ChoiceType::class;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'label' => 'label.radius',
            'help' => 'label.radius_help',
            'choices' => self::CHOICES,
            // Empty means whatever the theme says, so older blocks and the site's themes/ui.css keep control
            'placeholder' => 'label.radius_theme',
            'required' => false,
            'translation_domain' => 'ui',
        ]);
    }
}
