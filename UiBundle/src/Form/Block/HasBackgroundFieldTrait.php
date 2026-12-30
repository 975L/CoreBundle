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

// Opt-in colored background for section kinds: call addBackgroundField() and pass the "background" prop to the component
trait HasBackgroundFieldTrait
{
    private function addBackgroundField(FormBuilderInterface $builder): void
    {
        // Empty is the placeholder, not a choice: an unset value must keep meaning "no flat"
        $builder->add('background', ChoiceType::class, [
            'label' => 'label.section_background',
            'help' => 'label.section_background_help',
            'choices' => [
                'label.section_background_muted' => 'muted',
                'label.section_background_primary' => 'primary',
                'label.section_background_dark' => 'dark',
            ],
            'placeholder' => 'label.section_background_none',
            'required' => false,
        ]);
    }
}
