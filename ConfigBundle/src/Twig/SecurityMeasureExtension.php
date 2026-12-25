<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Twig;

use c975L\ConfigBundle\Service\SecurityMeasures;
use Twig\Attribute\AsTwigFunction;

class SecurityMeasureExtension
{
    public function __construct(
        private readonly SecurityMeasures $securityMeasures,
    ) {
    }

    // Whether that measure is seen in place: "https", "csp", "backup", "offsite-backup" or "observatory"
    #[AsTwigFunction('security_measure')]
    public function has(string $measure): bool
    {
        return $this->securityMeasures->has($measure);
    }
}
