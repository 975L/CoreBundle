<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Service;

use c975L\UiBundle\Entity\Form;
use Symfony\Component\String\Slugger\SluggerInterface;

// Derives unique field and output names from labels after the whole collection is bound, as both are variables
class FormFieldNamer
{
    public function __construct(private readonly SluggerInterface $slugger)
    {
    }

    public function nameFields(Form $form): void
    {
        $usedNames = [];
        foreach ($form->getFields() as $field) {
            // Restricted field names are lookup keys for code, so relabelling must not rename them
            if ($field->isRestricted() && null !== $field->getName()) {
                $usedNames[] = $field->getName();

                continue;
            }

            $field->setName($this->uniqueName((string) $field->getLabel(), $usedNames));
        }

        foreach ($form->getOutputs() as $output) {
            $output->setName($this->uniqueName((string) $output->getLabel(), $usedNames));
        }
    }

    /** @param list<string> $usedNames */
    private function uniqueName(string $label, array &$usedNames): string
    {
        $base = strtolower($this->slugger->slug($label)->toString());
        $name = $base;
        $suffix = 2;
        while (in_array($name, $usedNames, true)) {
            $name = $base . '-' . $suffix++;
        }
        $usedNames[] = $name;

        return $name;
    }
}
