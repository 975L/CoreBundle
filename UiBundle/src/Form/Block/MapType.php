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
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints\Range;

// Places and height only; the provider and its API key are site-wide settings, not a per-block choice
class MapType extends AbstractBlockType
{
    use HasAnchorFieldTrait;

    // Zoom levels 0 to 19 shared by tile providers, only read for a single point as several are framed by bounds
    private const int ZOOM_MIN = 1;
    private const int ZOOM_MAX = 19;

    public function __construct(private readonly BlockAnchorSlugger $anchorSlugger)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $this->addAnchorField($builder, $this->anchorSlugger);

        $builder
            ->add('title', TextType::class, [
                'label' => 'label.title',
                'required' => false,
            ])
            // A class and not a height in pixels: an inline style is what a Content-Security-Policy refuses, and three sizes are what a page composed of blocks actually needs
            ->add('height', ChoiceType::class, [
                'label' => 'label.map_height',
                'choices' => [
                    'label.map_height_small' => 'small',
                    'label.map_height_medium' => 'medium',
                    'label.map_height_large' => 'large',
                ],
            ])
            // Places listed under the map or in the browser's native picker, which suits long lists by first letter
            ->add('list', ChoiceType::class, [
                'label' => 'label.map_list',
                'choices' => [
                    'label.map_list_full' => 'full',
                    'label.map_list_select' => 'select',
                ],
            ])
            ->add('zoom', IntegerType::class, [
                'label' => 'label.map_zoom',
                'help' => 'label.map_zoom_help',
                'constraints' => [new Range(min: self::ZOOM_MIN, max: self::ZOOM_MAX)],
            ])
            ->add('points', CollectionType::class, [
                'label' => 'label.map_points',
                'entry_type' => MapPointType::class,
                'allow_add' => true,
                'allow_delete' => true,
                'by_reference' => false,
                'prototype' => true,
            ]);
    }
}
