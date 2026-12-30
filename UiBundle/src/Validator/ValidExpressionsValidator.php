<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Validator;

use c975L\UiBundle\Entity\Form;
use c975L\UiBundle\Service\ExpressionEvaluator;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

// Runs on every Form save since FormFieldNamer derives names from labels, so relabelling a field surfaces the broken formula as an error
class ValidExpressionsValidator extends ConstraintValidator
{
    public function __construct(private readonly ExpressionEvaluator $expressionEvaluator)
    {
    }

    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof ValidExpressions) {
            throw new UnexpectedTypeException($constraint, ValidExpressions::class);
        }

        if (!$value instanceof Form || !$value->isCalculator()) {
            return;
        }

        // Expressions see only what is declared before them, so the list grows with each output, preventing self-reference and mutual waits
        $variableNames = [];
        foreach ($value->getFields() as $field) {
            if ($field->isNumeric()) {
                $variableNames[] = $field->getVariableName();
            }
        }

        foreach ($value->getOutputs() as $output) {
            $error = $this->expressionEvaluator->lint($output->getExpression(), $variableNames);
            if (null !== $error) {
                // Set on the collection, not a row: removeElement() leaves key holes that would mispoint, and the message names the faulty output
                $this->context
                    ->buildViolation('label.expression_invalid')
                    ->setParameter('%output%', (string) $output->getLabel())
                    ->setParameter('%error%', $error)
                    ->atPath('outputs')
                    ->addViolation();
            }

            $variableNames[] = $output->getVariableName();
        }
    }
}
