<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Validator\Constraints;

use Symfony\Component\Validator\Constraints\Compound;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotCompromisedPassword;
use Symfony\Component\Validator\Constraints\Regex;

// Single password rule everywhere: 8 characters minimum with lowercase, uppercase, digit and sign, one clear message unlike PasswordStrength's score, and no breached password
#[\Attribute(\Attribute::TARGET_PROPERTY | \Attribute::TARGET_METHOD)]
class PasswordPolicy extends Compound
{
    public const string PATTERN = '/^(?=.*\p{Ll})(?=.*\p{Lu})(?=.*\p{N})(?=.*[^\p{L}\p{N}]).{8,}$/u';

    // Checked in this order, the rule itself first
    #[\Override]
    protected function getConstraints(array $options): array
    {
        return [
            new Regex(pattern: self::PATTERN, message: 'text.password_complexity'),
            new Length(max: 25, maxMessage: 'text.password_max_length'),
            new NotCompromisedPassword(),
        ];
    }
}
