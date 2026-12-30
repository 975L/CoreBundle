<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Service;

use Symfony\Component\ExpressionLanguage\ExpressionFunction;
use Symfony\Component\ExpressionLanguage\ExpressionLanguage;

// FormOutput expression language, parent registerFunctions() skipped to drop "constant()" and "enum()", only floats as variables
class CalculatorExpressionLanguage extends ExpressionLanguage
{
    public const FUNCTIONS = ['abs', 'ceil', 'floor', 'max', 'min', 'round'];

    #[\Override]
    protected function registerFunctions(): void
    {
        foreach (self::FUNCTIONS as $function) {
            $this->addFunction(ExpressionFunction::fromPhp($function));
        }
    }
}
