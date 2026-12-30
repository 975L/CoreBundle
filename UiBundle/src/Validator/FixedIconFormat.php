<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Validator;

use Symfony\Component\Validator\Constraint;

// Class-level constraint on Media for favicon, apple-touch-icon and og-image roles, checked by FixedIconFormatValidator against server rasterization support
#[\Attribute(\Attribute::TARGET_CLASS)]
class FixedIconFormat extends Constraint
{
    public string $message = 'label.fixed_icon_invalid_format';

    #[\Override]
    public function getTargets(): string
    {
        return self::CLASS_CONSTRAINT;
    }
}
