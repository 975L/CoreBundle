<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Form\Block;

use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;

// Opt-in free site CSS classes for prose kinds via addCssClassesField(), wrapped by BlockExtension; unlike the closed list
trait HasCssClassesFieldTrait
{
    private function addCssClassesField(FormBuilderInterface $builder): void
    {
        // Free text for site classes, filtered at render time (wrapInCssClasses) as that also covers imported values
        $builder->add('cssClasses', TextType::class, [
            'label' => 'label.css_classes_free',
            'help' => 'label.css_classes_free_help',
            'required' => false,
        ]);
    }
}
