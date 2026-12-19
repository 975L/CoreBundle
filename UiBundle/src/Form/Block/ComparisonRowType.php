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

// One compared point of ComparisonTableType: what it is, then its cells on one line, one per column - a line rather than a list of fields, a block translating one level of its collections only
class ComparisonRowType extends AbstractBlockType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('label', TextType::class, [
                'label' => 'label.label',
            ])
            ->add('cells', TextType::class, [
                'label' => 'label.cells',
                'help' => 'help.comparison_cells',
                'required' => false,
            ]);
    }
}
