<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Form\Block;

use c975L\UiBundle\Form\TrixEditorType;
use c975L\UiBundle\Validator\SafeUrl;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;

// Never picked manually, only documents the fields CollectionExtension::renderItems() fills, plus the computed "detailUrl"
class CollectionItemType extends AbstractBlockType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                'label' => 'label.title',
                'required' => false,
            ])
            ->add('content', TrixEditorType::class, [
                'label' => 'label.content',
                'required' => false,
            ])
            ->add('url', TextType::class, [
                'label' => 'label.url',
                'required' => false,
                'constraints' => [new SafeUrl()],
            ])
            ->add('imageUrl', TextType::class, [
                'label' => 'label.url',
                'required' => false,
                'constraints' => [new SafeUrl()],
            ])
            ->add('buttonLabel', TextType::class, [
                'label' => 'label.button_label',
                'required' => false,
            ])
            ->add('buttonIcon', TextType::class, [
                'label' => 'label.identifier',
                'required' => false,
            ])
            ->add('detailUrl', TextType::class, [
                'label' => 'label.url',
                'required' => false,
                'constraints' => [new SafeUrl()],
            ]);
    }
}
