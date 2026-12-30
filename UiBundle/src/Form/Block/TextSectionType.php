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
use c975L\UiBundle\Service\BlockAnchorSlugger;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;

class TextSectionType extends AbstractBlockType
{
    use HasBackgroundFieldTrait;
    use HasCssClassesFieldTrait;

    // ".text-section--{tone}" modifier; "normal" is the default and writes no class, so older sections render unchanged
    public const TONES = ['normal', 'secondary'];

    public function __construct(
        private readonly BlockAnchorSlugger $anchorSlugger,
    ) {
    }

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
            // Not user-editable: derived from the title above, or from the eyebrow when there is none, used as the in-page anchor
            ->add('slug', HiddenType::class, [
                'required' => false,
            ])
            // Optional like the title, either alone being valid, so a heading over cards needs no forced paragraph
            ->add('content', TrixEditorType::class, [
                'label' => 'label.content',
                'required' => false,
            ])
            // Lead size and quieter color, as a companion paragraph at body size reads as a stray caption
            ->add('tone', ChoiceType::class, [
                'label' => 'label.text_tone',
                'help' => 'label.text_tone_help',
                'choices' => array_combine(
                    array_map(static fn (string $tone): string => 'label.text_tone_' . $tone, self::TONES),
                    self::TONES
                ),
                // No placeholder, same as every other stored-choice field: an unset value has to keep meaning "normal"
                'placeholder' => false,
            ]);

        $this->addBackgroundField($builder);
        $this->addCssClassesField($builder);

        $builder->addEventListener(
            FormEvents::SUBMIT,
            function (FormEvent $event): void {
                $data = $event->getData();
                // The eyebrow sources the slug when there is no title, so the in-page anchor doesn't vanish
                $data['slug'] = $this->anchorSlugger->slugify($data['title'] ?? null, $data['eyebrow'] ?? null) ?? '';
                $event->setData($data);
            }
        );
    }
}
