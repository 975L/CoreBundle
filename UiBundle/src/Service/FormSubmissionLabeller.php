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

// Turns what a visitor submitted through a Form into what a person reads: each field under its label, a choice by its option, a checkbox as yes or no, a calculator's results after them. Shared by the e-mail a form sends (see SendEmailFormAction) and the visitors' reports (see ReportService)
class FormSubmissionLabeller
{
    public function __construct(
        private readonly TranslatorInterface $translator,
        // Optional: without it, a calculator's results are simply left out
        private readonly ?ExpressionEvaluator $expressionEvaluator = null,
        private readonly PriceFormatter $priceFormatter = new PriceFormatter(),
    ) {
    }

    // What a submission reads as, label => value: each field as the visitor read it - a choice by its option's label, "A4" rather than the "1.6" a formula reads - then, for a calculator given this action, each visible result as the page showed it. A repeated label is disambiguated here, only "name" being unique, else one value would be lost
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

    // A choice's submitted value is what a formula reads, its label what the visitor picked - the value itself when no option matches it any more. A checkbox reads as a translated yes/no rather than a bare 1 or nothing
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
