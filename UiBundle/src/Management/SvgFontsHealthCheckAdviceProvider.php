<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Management;

use c975L\ConfigBundle\Entity\HealthCheckResult;
use c975L\ConfigBundle\Management\HealthCheckAdviceBuilder;
use c975L\ConfigBundle\Management\HealthCheckAdviceProviderInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

// Advice for "svg-fonts" rows: names the menu entry to convert text to paths, which the row alone doesn't explain
class SvgFontsHealthCheckAdviceProvider implements HealthCheckAdviceProviderInterface
{
    public function __construct(
        private readonly TranslatorInterface $translator,
    ) {
    }

    public function buildAdvice(array $results): array
    {
        $advice = [];

        foreach ($results as $result) {
            // The OK rows are what lets a corrected file go back to green, and they need no advice at all: a vectorized file has nothing left to do
            if (SvgFontsHealthCheckProvider::KIND !== $result->getKind() || HealthCheckResult::STATUS_WARNING !== $result->getStatus()) {
                continue;
            }

            $advice[HealthCheckAdviceBuilder::key($result)] = [
                $this->line('label.health_check_advice_svg_fonts_vectorize'),
                $this->line('label.health_check_advice_svg_fonts_served_as_image'),
            ];
        }

        return $advice;
    }

    // No url on either line: the row already carries the edit link to the media, and the work itself happens in a drawing tool, nowhere this site could send anyone
    private function line(string $translationId): array
    {
        return [
            'text' => $this->translator->trans($translationId, [], 'ui'),
            'url' => null,
        ];
    }
}
