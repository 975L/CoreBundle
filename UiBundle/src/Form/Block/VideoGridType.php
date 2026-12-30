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
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;

// Sub-form of "video_grid", whose slots are full video blocks, so consent handling isn't duplicated
class VideoGridType extends AbstractSectionHeadContainerType
{
    #[\Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        parent::buildForm($builder, $options);

        // Same "see it all elsewhere" pair as PortfolioGridType, rendered beside the head - a channel, a playlist, a fuller listing
        $builder
            ->add('linkLabel', TextType::class, [
                'label' => 'label.link_label',
                'required' => false,
            ])
            ->add('linkUrl', LinkTargetType::class, [
                'label' => 'label.url',
                'required' => false,
            ]);
    }
}
