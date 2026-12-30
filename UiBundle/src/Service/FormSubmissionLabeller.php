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
use c975L\UiBundle\Entity\FormField;
use c975L\UiBundle\Form\FormSubmissionType;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Contracts\Translation\TranslatorInterface;

// Turns a Form submission into readable lines, shared by the form email and visitor reports
class FormSubmissionLabeller
{
    public function __construct(
        private readonly TranslatorInterface $translator,
        // Optional: without it, a calculator's results are simply left out
        private readonly ?ExpressionEvaluator $expressionEvaluator = null,
        private readonly PriceFormatter $priceFormatter = new PriceFormatter(),
    ) {
    }

    // Submission as label => value as the visitor read it, with visible results, disambiguating repeated labels
    /**
     * @param list<string> $exceptNames the fields a caller reads on its own, by name
     *
     * @return array<string, mixed>
     */
    public function labelledFields(Form $form, array $submittedData, array $exceptNames = []): array
    {
        $pairs = [];
        foreach ($form->getFields() as $field) {
            if (\in_array($field->getName(), $exceptNames, true)) {
                continue;
            }
            // Labelled as the page showed it, price included and a link's brackets dropped
            $label = FormSubmissionType::plainLabel($this->priceFormatter->label($field, (string) $field->getLabel(), $this->translator->getLocale()), $field->getUrl());
            $pairs[] = [$label, $this->readableValue($field, $submittedData[$field->getName()] ?? null)];
        }

        $pairs = [...$pairs, ...$this->resultPairs($form, $submittedData)];

        $labelled = [];
        $labelCounts = [];
        foreach ($pairs as [$label, $value]) {
            $labelCounts[$label] = ($labelCounts[$label] ?? 0) + 1;
            $key = $labelCounts[$label] > 1 ? sprintf('%s (%d)', $label, $labelCounts[$label]) : $label;
            $labelled[$key] = $value;
        }

        return $labelled;
    }

    // A calculator's visible results as the page showed them, none for a plain form or without an evaluator
    private function resultPairs(Form $form, array $submittedData): array
    {
        if (!$form->isCalculator() || null === $this->expressionEvaluator) {
            return [];
        }

        $pairs = [];
        $results = $this->expressionEvaluator->compute($form, $submittedData);
        foreach ($form->getVisibleOutputs() as $output) {
            $result = $results[(string) $output->getName()] ?? null;

            // A detail line of an option left unticked is left out, as the page left it out
            if ($output->isHiddenWhenZero() && empty($result['value'])) {
                continue;
            }
            $pairs[] = [(string) $output->getLabel(), $result['formatted'] ?? null];
        }

        return $pairs;
    }

    // A TYPE_IMAGE value as a list, whether the field takes one photo or several
    /** @return UploadedFile[] */
    public static function uploadedFiles(mixed $value): array
    {
        return array_values(array_filter(is_array($value) ? $value : [$value], static fn (mixed $file): bool => $file instanceof UploadedFile));
    }

    // Shows a choice's label, or its value when no option matches, and a translated yes/no for checkboxes
    private function readableValue(FormField $field, mixed $value): mixed
    {
        if (FormField::TYPE_CHECKBOX === $field->getType()) {
            return $this->translator->trans(filter_var($value, FILTER_VALIDATE_BOOLEAN) ? 'label.yes' : 'label.no', [], 'ui');
        }

        // Photos read by their names, the files themselves being attached (see SendEmailFormAction::attachments())
        if (FormField::TYPE_IMAGE === $field->getType()) {
            return implode(', ', array_map(static fn (UploadedFile $file): string => $file->getClientOriginalName(), self::uploadedFiles($value)));
        }

        // A date reads as the visitor's language writes it, a \DateTime being something neither "{{ value }}" nor an EmailTemplate can print
        if ($value instanceof \DateTimeInterface) {
            return (string) \IntlDateFormatter::formatObject($value, [\IntlDateFormatter::LONG, \IntlDateFormatter::NONE], $this->translator->getLocale());
        }

        if (FormField::TYPE_CHOICE !== $field->getType() || null === $value) {
            return $value;
        }

        foreach ($field->getOptions() as $option) {
            if ((string) $option['value'] === (string) $value) {
                return $this->priceFormatter->optionLabel($field, (string) $option['label'], (string) $option['value'], $this->translator->getLocale());
            }
        }

        return $value;
    }
}
