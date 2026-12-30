<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Form\Block;

use c975L\UiBundle\Form\LinkTargetType;
use c975L\UiBundle\Service\BlockAnchorSlugger;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;

// Each project card itself comes from this block's medias (see MediaUploadType's "portfolio_grid" context: label = project title, description = project text, url = outbound link)
class PortfolioGridType extends AbstractBlockType
{
    use HasAnchorFieldTrait;

    public function __construct(private readonly BlockAnchorSlugger $anchorSlugger)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $this->addAnchorField($builder, $this->anchorSlugger);

        $builder
            ->add('eyebrow', TextType::class, [
                'label' => 'label.eyebrow',
                'required' => false,
            ])
            ->add('title', TextType::class, [
                'label' => 'label.title',
                'required' => false,
            ])
            // Same heading level field as CollectionType's: project titles are <h3> under a block head, <h2> without
            ->add('level', ChoiceType::class, [
                'label' => 'label.collection_item_level',
                'help' => 'label.collection_item_level_help',
                'required' => false,
                'choices' => [
                    'label.collection_item_level_auto' => '',
                    'h2' => 'h2',
                    'h3' => 'h3',
                    'h4' => 'h4',
                ],
                // No placeholder: the stored empty value is the automatic choice itself, not the absence of one
                'placeholder' => false,
            ])
            ->add('linkLabel', TextType::class, [
                'label' => 'label.link_label',
                'required' => false,
            ])
            ->add('linkUrl', LinkTargetType::class, [
                'label' => 'label.url',
                'required' => false,
            ])
            // Switches grid markup: cards, or plain pictures in their uploaded ratio for covers and posters
            ->add('variant', ChoiceType::class, [
                'label' => 'label.variant',
                'required' => false,
                'choices' => [
                    'label.variant_card' => '',
                    'label.variant_plain' => 'plain',
                    'label.variant_thumbnail' => 'thumbnail',
                ],
                // No placeholder, same reading as the level field above: the stored empty value is itself a choice - the card - and not the absence of one
                'placeholder' => false,
            ])
            // Off by default so published grids render unchanged; projects keep their links either way
            ->add('zoom', CheckboxType::class, [
                'label' => 'label.image_zoom',
                'help' => 'label.image_zoom_help',
                'required' => false,
            ]);
    }
}
