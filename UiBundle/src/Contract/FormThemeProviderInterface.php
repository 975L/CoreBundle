<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Contract;

// Contributes Twig form themes to EasyAdmin, whose "only" keyword ignores twig.form_themes (auto-discovered)
interface FormThemeProviderInterface
{
    /** @return string[] Twig template paths, e.g. "@c975LUi/form/block_theme.html.twig" */
    public function getFormThemes(): array;
}
