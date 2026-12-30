<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Twig;

use c975L\UiBundle\Entity\Form;
use c975L\UiBundle\Entity\FormField;
use c975L\UiBundle\Entity\FormOutput;
use c975L\UiBundle\Service\FormTranslator;
use Twig\Attribute\AsTwigFunction;

// Translates a form's words for templates outside FormSubmissionType; named "ui_form_label" since "form_label" is Symfony's own, called with a FormView
class FormTranslationExtension
{
    public function __construct(
        private readonly FormTranslator $formTranslator,
    ) {
    }

    #[AsTwigFunction('ui_form_label')]
    public function getLabel(FormField | FormOutput $row): ?string
    {
        return $this->formTranslator->getLabel($row);
    }

    // The links under the submit button, labels in the language being read; their urls are localised by the block rendering the form (see InternalLinkLocalizerInterface)
    /** @return list<array{label: string, url: string}> */
    #[AsTwigFunction('ui_form_links')]
    public function getLinks(Form $form): array
    {
        return $this->formTranslator->getLinks($form);
    }
}
