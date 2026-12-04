<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Form\Block;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

// One entry of MindMapType's "branches" collection: its label and its leaves, one per line
class MindMapBranchType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('label', TextType::class, [
                'label' => 'label.mind_map_branch',
                'attr' => ['maxlength' => 30],
                'constraints' => [new Assert\NotBlank(), new Assert\Length(max: 30)],
            ])
            ->add('leaves', TextareaType::class, [
                'label' => 'label.mind_map_leaves',
                'help' => 'label.mind_map_leaves_help',
                'required' => false,
                'attr' => ['rows' => 4, 'maxlength' => 300],
                'constraints' => [new Assert\Length(max: 300)],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => null,
            'translation_domain' => 'ui',
        ]);
    }
}
