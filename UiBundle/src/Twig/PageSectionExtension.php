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

// Dependency-free, the providers behind PageSectionRuntime only being asked the first time a page draws its slots
class PageSectionExtension extends AbstractExtension
{
    #[\Override]
    public function getFunctions(): array
    {
        return [
            new TwigFunction('ui_page_sections', [PageSectionRuntime::class, 'sections'], ['is_safe' => ['html']]),
        ];
    }
}
