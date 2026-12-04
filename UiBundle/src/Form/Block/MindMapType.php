<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Form\Block;

use c975L\UiBundle\Service\BlockAnchorSlugger;
use c975L\UiBundle\Service\MindMapLayout;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

// A mind map written as a tree and laid out by the page (see MindMapLayout): its title, its centre and its branches, each holding its leaves
class MindMapType extends AbstractType
{
    use HasAnchorFieldTrait;

    public function __construct(private readonly BlockAnchorSlugger $anchorSlugger)
    {
    }

    // The bounds are those of the drawing: a longer centre, branch or leaf would run into its neighbour, more than eight branches would overlap
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $this->addAnchorField($builder, $this->anchorSlugger);

        $builder
            ->add('title', TextType::class, [
                'label' => 'label.title',
                'required' => false,
                'attr' => ['maxlength' => 80],
                'constraints' => [new Assert\Length(max: 80)],
            ])
            ->add('root', TextType::class, [
                'label' => 'label.mind_map_root',
                'attr' => ['maxlength' => 40],
                'constraints' => [new Assert\NotBlank(), new Assert\Length(max: 40)],
            ])
            ->add('branches', CollectionType::class, [
                'label' => 'label.mind_map_branches',
                'entry_type' => MindMapBranchType::class,
                'allow_add' => true,
                'allow_delete' => true,
                'by_reference' => false,
                'prototype' => true,
                'constraints' => [new Assert\Count(min: 1, max: MindMapLayout::MAX_BRANCHES)],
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
