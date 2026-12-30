<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Form\Block;

use c975L\UiBundle\Form\BlockClassChoiceType;
use c975L\UiBundle\Form\TrixEditorType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;

// Only player options here, as file and cover are block medias; fields match VideoIframeType's same <figure>
class VideoType extends AbstractBlockType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            // A single multi-select (same removable-tags widget as BlockClassChoiceType) rather than three separate checkboxes
            ->add('options', ChoiceType::class, [
                'label' => 'label.video_options',
                'help' => 'label.video_options_help',
                'choices' => [
                    'label.autoplay' => 'autoplay',
                    'label.muted' => 'muted',
                    'label.loop' => 'loop',
                ],
                'multiple' => true,
                'expanded' => false,
                'required' => false,
            ])
            ->add('title', TextType::class, [
                'label' => 'label.title',
                'required' => false,
            ])
            ->add('description', TrixEditorType::class, [
                'label' => 'label.description',
                'required' => false,
            ])
            ->add('width', TextType::class, [
                'label' => 'label.width',
                'required' => false,
            ])
            ->add('height', TextType::class, [
                'label' => 'label.height',
                'required' => false,
            ])
            ->add('class', BlockClassChoiceType::class);
    }
}
