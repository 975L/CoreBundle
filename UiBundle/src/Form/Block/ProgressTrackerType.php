<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Form\Block;

use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;

// Segmented sibling of ProgressBarType, counting discrete items out of a known total instead of a percentage
class ProgressTrackerType extends AbstractBlockType
{
    // Segment cap beyond which they are unreadable; the template clamps too, as fixtures and imports bypass the form
    public const int MAX_SEGMENTS = 60;

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('eyebrow', TextType::class, [
                'label' => 'label.eyebrow',
                'required' => false,
            ])
            ->add('title', TextType::class, [
                'label' => 'label.title',
                'required' => false,
            ])
            ->add('total', IntegerType::class, [
                'label' => 'label.total',
                'attr' => [
                    'min' => 1,
                    'max' => self::MAX_SEGMENTS,
                ],
            ])
            ->add('completed', IntegerType::class, [
                'label' => 'label.completed',
                'attr' => [
                    'min' => 0,
                    'max' => self::MAX_SEGMENTS,
                ],
            ])
            ->add('note', TextareaType::class, [
                'label' => 'label.note',
                'required' => false,
                // Opt-in marker read by the block form theme, which is what puts Donovan under a plain textarea
                'attr' => ['data-ai-rephrase' => true],
            ]);
    }
}
