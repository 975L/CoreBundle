<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Contract;

// Implement to seed the Form/EmailTemplate an imported "form" block needs, since exports carry blocks only; consumed by BlockDataImporter
interface FormBlockDependencyProviderInterface
{
    /**
     * @param array $blockData one {kind, data} block array, as found in a content export
     */
    public function ensureFormBlockDependenciesExist(array $blockData): void;
}
