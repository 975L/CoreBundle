<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Form;

use c975L\UiBundle\Form\ChoiceList\LinkTargetChoiceLoader;
use c975L\UiBundle\Registry\LinkTargetRegistry;
use c975L\UiBundle\Validator\SafeUrl;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;

// Link picked from the searchable pages and sections list, or typed by hand as a new entry (LinkTargetChoiceLoader)
class LinkTargetType extends AbstractType
{
    public function __construct(private readonly LinkTargetRegistry $registry)
    {
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'help' => 'label.link_target_help',
            'translation_domain' => 'ui',
            'choice_translation_domain' => false,
            // An empty first line even on a required field (a button's url): without it a new block would come out already pointing at the first page of the list
            'placeholder' => '',
            // One loader per field: it remembers the address this very field holds, so it can show it
            'choice_loader' => fn (Options $options): LinkTargetChoiceLoader => new LinkTargetChoiceLoader($this->registry->all()),
            // Lets EasyAdmin's autocomplete accept typed values, keeping the widget whatever the list size
            'attr' => ['data-ea-autocomplete-allow-item-create' => 'true'],
            // A typed address is the editor's own words: listed or not, nothing a browser would run goes through
            'constraints' => [new SafeUrl()],
        ]);
    }

    #[\Override]
    public function getParent(): string
    {
        return ChoiceType::class;
    }
}
