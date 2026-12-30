<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Form;

use c975L\UiBundle\Entity\Media;
use c975L\UiBundle\Registry\MediaUsageRegistry;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;

// Read-only "used in" list on the Media edit form, as formatValue() doesn't apply to New/Edit and would show an editable id
class MediaUsagesType extends AbstractType
{
    public function __construct(private readonly MediaUsageRegistry $mediaUsageRegistry)
    {
    }

    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        $media = $form->getParent()?->getData();

        $view->vars['mediaId'] = $media instanceof Media ? $media->getId() : null;
        $view->vars['usages'] = $media instanceof Media
            ? $this->mediaUsageRegistry->getUsages([$media])[$media->getId()] ?? []
            : [];
    }

    // Needs a parent type, else it gets no FormType machinery and renders nothing
    #[\Override]
    public function getParent(): string
    {
        return TextType::class;
    }

    #[\Override]
    public function getBlockPrefix(): string
    {
        return 'media_usages';
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'mapped' => false,
            'required' => false,
        ]);
    }
}
