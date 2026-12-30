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
use c975L\UiBundle\Entity\FormOutput;
use Symfony\Component\ExpressionLanguage\SyntaxError;
use Symfony\Contracts\Translation\TranslatorInterface;

// Evaluates calculator outputs in order, in PHP only, so a later JS evaluator must match this grammar
class ExpressionEvaluator
{
    // Whitelist grammar checked before parsing, excluding strings, property access and "matches"
    private const string ALLOWED_CHARACTERS = '/^[0-9A-Za-z_\s+\-*\/%(),.]*$/';

    public function __construct(
        private readonly CalculatorExpressionLanguage $expressionLanguage,
        private readonly TranslatorInterface $translator,
        private readonly FormTranslator $formTranslator,
        private readonly PriceFormatter $priceFormatter = new PriceFormatter(),
    ) {
    }

    // Every variable an expression of this Form may name: its numeric fields, plus its outputs
    /** @return list<string> */
    public function variableNames(Form $form): array
    {
        $names = [];
        foreach ($form->getFields() as $field) {
            if ($field->isNumeric()) {
                $names[] = $field->getVariableName();
            }
        }
        foreach ($form->getOutputs() as $output) {
            $names[] = $output->getVariableName();
        }

        return $names;
    }

    // Checked at save time, never at render time - an admin gets the error on the screen where the formula was typed.
    /**
     * @param list<string> $variableNames
     *
     * @return string|null the translated reason it can't be evaluated, or null when it can
     */
    public function lint(?string $expression, array $variableNames): ?string
    {
        $expression = trim((string) $expression);
        if ('' === $expression) {
            return $this->translator->trans('text.expression_empty', [], 'ui');
        }

        // Flags a decimal comma like 1,15, read as two arguments, only when no space follows
        if (preg_match('/\d,\d/', $expression)) {
            return $this->translator->trans('text.expression_decimal_comma', [], 'ui');
        }

        if (!preg_match(self::ALLOWED_CHARACTERS, $expression)) {
            return $this->translator->trans('text.expression_forbidden_characters', [], 'ui');
        }

        // Counted here rather than left to the parser: an unclosed bracket is what a long formula actually gets wrong, and saying which way it is unbalanced beats naming the character position it was noticed at
        if (null !== $parenthesis = $this->unbalancedParenthesis($expression)) {
            return $parenthesis;
        }

        // Checks names before parsing, to name the typo and the closest match in the admin's language
        if (null !== $variable = $this->unknownVariable($expression, $variableNames)) {
            return $variable;
        }

        try {
            $this->expressionLanguage->lint($expression, $variableNames);
        } catch (SyntaxError $e) {
            // Other parse errors, led in the admin's language with the parser's wording kept for its position
            return $this->translator->trans('text.expression_not_understood', ['%error%' => $e->getMessage()], 'ui');
        }

        return null;
    }

    // Which way the brackets fail to match, or null when they do
    private function unbalancedParenthesis(string $expression): ?string
    {
        $open = substr_count($expression, '(');
        $close = substr_count($expression, ')');

        if ($open === $close) {
            return null;
        }

        return $this->translator->trans(
            $open > $close ? 'text.expression_unclosed_parenthesis' : 'text.expression_unopened_parenthesis',
            ['%missing%' => abs($open - $close)],
            'ui'
        );
    }

    /** @param list<string> $variableNames */
    private function unknownVariable(string $expression, array $variableNames): ?string
    {
        // A name before "(" is a function call, the possessive quantifier preventing a partial match like "roun"
        preg_match_all('/[A-Za-z_][A-Za-z0-9_]*+(?!\s*\()/', $expression, $matches);

        foreach ($matches[0] as $name) {
            if (in_array($name, $variableNames, true)) {
                continue;
            }

            $closest = $this->closestName($name, $variableNames);

            return null === $closest
                ? $this->translator->trans('text.expression_unknown_variable', ['%variable%' => $name], 'ui')
                : $this->translator->trans('text.expression_unknown_variable_suggestion', ['%variable%' => $name, '%suggestion%' => $closest], 'ui');
        }

        return null;
    }

    // The name the admin most likely meant, or null when none is close enough to be worth naming.
    /** @param list<string> $variableNames */
    private function closestName(string $name, array $variableNames): ?string
    {
        // A third of the name's own length, so a long variable tolerates the handful of characters a short one must not: "budget_e85" suggested for "budget_e58", nothing suggested for "toto"
        $tolerance = max(2, (int) (mb_strlen($name) / 3));
        $closest = null;

        foreach ($variableNames as $candidate) {
            $distance = levenshtein($name, $candidate);
            if ($distance <= $tolerance) {
                $tolerance = $distance;
                $closest = $candidate;
            }
        }

        return $closest;
    }

    // Runs the whole calculator once.
    /**
     * @param array<string, mixed> $inputs raw submitted values keyed by FormField::getName()
     *
     * @return array<string, array{value: float|null, formatted: string|null}> keyed by FormOutput::getName()
     */
    public function compute(Form $form, array $inputs): array
    {
        // One query for every result's words rather than one apiece, format() below reading each unit from the cache it fills
        $this->formTranslator->preloadOutputs($form->getOutputs());

        $variables = [];
        foreach ($form->getFields() as $field) {
            if ($field->isNumeric()) {
                // A priced field reads as its value times its price, the price being typed once on the field rather than again in every formula
                $variables[$field->getVariableName()] = $this->numeric($field, $inputs[(string) $field->getName()] ?? null) * ($field->getPriceAmount() ?? 1.0);
            }
        }

        $results = [];
        foreach ($form->getOutputs() as $output) {
            $value = $this->evaluate($output, $variables);
            // A failed output is declared as 0.0 so later ones don't cascade into errors
            $variables[$output->getVariableName()] = $value ?? 0.0;

            $results[(string) $output->getName()] = [
                'value' => $value,
                'formatted' => null === $value ? null : $this->format($output, $value),
            ];
        }

        return $results;
    }

    // One formula; any error, such as division by zero or a half-typed formula, means no result, not a 500
    private function evaluate(FormOutput $output, array $variables): ?float
    {
        try {
            $value = $this->expressionLanguage->evaluate((string) $output->getExpression(), $variables);
        } catch (\Throwable) {
            return null;
        }

        return is_numeric($value) && is_finite((float) $value) ? (float) $value : null;
    }

    // Value, then default, then what the control shows, so results match the screen even without JavaScript
    private function numeric(FormField $field, mixed $submitted): float
    {
        // A ticked box arrives as true from a POST and as "1" from the calculator's GET, an unticked one as false or "0" - only an absent one falls back to its default
        if (FormField::TYPE_CHECKBOX === $field->getType()) {
            return filter_var($submitted ?? $field->getDefaultValue(), FILTER_VALIDATE_BOOLEAN) ? 1.0 : 0.0;
        }

        foreach ([$submitted, $field->getDefaultValue(), $this->initial($field)] as $candidate) {
            if (is_numeric($candidate)) {
                return (float) $candidate;
            }
        }

        return 0.0;
    }

    // Browser default for untouched fields: middle of a range, first option of a choice
    private function initial(FormField $field): mixed
    {
        return match ($field->getType()) {
            FormField::TYPE_RANGE => (($field->getMinValue() ?? 0.0) + ($field->getMaxValue() ?? 100.0)) / 2,
            FormField::TYPE_CHOICE => $field->getOptions()[0]['value'] ?? null,
            default => null,
        };
    }

    // Formatted server-side and handed to the browser ready to print, so the same formula shows the same number whether the page was rendered or refreshed by fetch
    private function format(FormOutput $output, float $value): string
    {
        // A currency is written by PriceFormatter, the same one that prints the prices in the fields' labels
        if (FormOutput::FORMAT_CURRENCY === $output->getFormat()) {
            $formatted = $this->priceFormatter->format($value, $this->translator->getLocale(), $output->getDecimals());
        } else {
            $formatter = new \NumberFormatter($this->translator->getLocale(), \NumberFormatter::DECIMAL);
            $formatter->setAttribute(\NumberFormatter::FRACTION_DIGITS, $output->getDecimals());
            $formatted = $formatter->format($value);
            if (FormOutput::FORMAT_PERCENT === $output->getFormat()) {
                $formatted .= "\u{00A0}%";
            }
        }

        // Non-breaking space before the unit, translated like the label since units are often words
        $unit = trim((string) $this->formTranslator->getUnit($output));

        return ($formatted ?: (string) $value) . ('' === $unit ? '' : "\u{00A0}" . $unit);
    }
}
