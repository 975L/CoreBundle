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

// Cards per row (6, 3 or 2) via --card-width-* tokens, a count not a width, unlike BlockClassChoiceType
class BlockCardSizeChoiceType extends AbstractType
{
    public const CHOICES = [
        'label.card_size_compact' => 'compact',
        'label.card_size_big' => 'big',
    ];

    #[\Override]
    public function getParent(): string
    {
        return ChoiceType::class;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'label' => 'label.card_size',
            'help' => 'label.card_size_help',
            'choices' => self::CHOICES,
            // Empty is the placeholder, meaning the default row of three that older cards must keep
            'placeholder' => 'label.card_size_default',
            'required' => false,
            'translation_domain' => 'ui',
        ]);
    }
}
