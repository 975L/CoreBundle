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
use c975L\UiBundle\Registry\CollectionSourceRegistry;
use c975L\UiBundle\Service\BlockAnchorSlugger;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Validator\Constraints\Range;

// Items are never-persisted "collection_item" Blocks, so only the source and limit are chosen here
class CollectionType extends AbstractBlockType
{
    use HasAnchorFieldTrait;

    use HasBackgroundFieldTrait;

    public function __construct(
        private readonly CollectionSourceRegistry $sourceRegistry,
        private readonly BlockAnchorSlugger $anchorSlugger,
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $this->addAnchorField($builder, $this->anchorSlugger);

        $choices = $this->sourceRegistry->choices();

        $builder
            ->add('source', ChoiceType::class, [
                'label' => 'label.source',
                'choices' => $choices,
                // With no CollectionSourceProviderInterface yet, a disabled placeholder explains why the select is empty
                'placeholder' => [] === $choices ? 'label.no_collection_source_available' : null,
            ])
            ->add('limit', IntegerType::class, $this->limitOptions(null))
            // Draws random items from the whole source at render time, the limit applied after, so each visit differs
            ->add('order', ChoiceType::class, [
                'label' => 'label.collection_order',
                'help' => 'label.collection_order_help',
                'required' => false,
                'choices' => [
                    'label.collection_order_source' => '',
                    'label.collection_order_random' => 'random',
                ],
            ])
            ->add('eyebrow', TextType::class, [
                'label' => 'label.eyebrow',
                'required' => false,
            ])
            ->add('title', TextType::class, [
                'label' => 'label.title',
                'required' => false,
            ])
            // Item heading level, else <h3> under a titled block or <h2> without; set it for collections nested deeper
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
                // No placeholder, same reading as CollectionEntryType's "pick": the stored empty value is itself a choice - the automatic one - and not the absence of one
                'placeholder' => false,
            ])
            // "Voir tout" link next to the head, e.g. pointing at a fuller listing elsewhere - same pair of fields as PortfolioGridType, rendered next to the head in either variant (see Collection/Grid.html.twig)
            ->add('linkLabel', TextType::class, [
                'label' => 'label.link_label',
                'required' => false,
            ])
            ->add('linkUrl', LinkTargetType::class, [
                'label' => 'label.url',
                'required' => false,
            ])
            // Slug of a Page rendering per-item detail views, used here only to decide whether item titles link to their detail URL
            ->add('detailPage', TextType::class, [
                'label' => 'label.detail_page',
                'help' => 'label.detail_page_help',
                'required' => false,
            ])
            // Item markup variant per block: "compact" is a thumbnail-width card, "portrait" puts the picture above the name
            ->add('variant', ChoiceType::class, [
                'label' => 'label.variant',
                'help' => 'label.variant_help',
                'required' => false,
                'choices' => [
                    'label.variant_card' => '',
                    'label.variant_compact' => 'compact',
                    'label.variant_portfolio' => 'portfolio',
                    'label.variant_portrait' => 'portrait',
                ],
            ]);

        // A row of items is a full-width section, its flat background setting it apart without a wrapping container
        $this->addBackgroundField($builder);

        // Says how many "leave empty" shows, set here because the stored source is only known once data is set
        $builder->addEventListener(FormEvents::PRE_SET_DATA, function (FormEvent $event): void {
            $data = $event->getData();
            $total = \is_array($data) ? $this->sourceRegistry->count($data['source'] ?? '') : null;

            if (null !== $total) {
                $event->getForm()->add('limit', IntegerType::class, $this->limitOptions($total));
            }
        });
    }

    // The same field either way, its help carrying the source's own total when that source can give it
    private function limitOptions(?int $total): array
    {
        return [
            'label' => 'label.limit',
            'help' => null === $total ? 'label.collection_limit_help' : 'label.collection_limit_help_total',
            'help_translation_parameters' => null === $total ? [] : ['%total%' => $total],
            'required' => false,
            'attr' => ['min' => 1],
            // A zero or negative limit would reach setMaxResults() or array_slice() and break the public page
            'constraints' => [new Range(min: 1)],
        ];
    }

    // Avoids the derived "collection" block prefix, which collides with Symfony's CollectionType and breaks EasyAdmin's theme
    #[\Override]
    public function getBlockPrefix(): string
    {
        return 'block_collection';
    }
}
