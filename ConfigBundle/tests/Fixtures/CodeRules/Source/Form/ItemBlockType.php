<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Fixtures\CodeRules\Source\Form;

use c975L\UiBundle\Form\Block\AbstractSectionHeadContainerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;

// Good: a block's form builds fresh data, a parent up the chain setting "data_class" to null
class ItemBlockType extends AbstractSectionHeadContainerType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('intro', TextType::class, ['data' => 'intro']);
    }
}
