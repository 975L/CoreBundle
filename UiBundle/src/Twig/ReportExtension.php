<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

// Dependency-free on purpose, same reading as ReviewExtension: the settings behind ReportRuntime are only read the first time a template draws a report link
class ReportExtension extends AbstractExtension
{
    #[\Override]
    public function getFunctions(): array
    {
        return [
            new TwigFunction('ui_report', [ReportRuntime::class, 'link'], ['is_safe' => ['html']]),
            new TwigFunction('ui_report_enabled', [ReportRuntime::class, 'enabled']),
        ];
    }
}
