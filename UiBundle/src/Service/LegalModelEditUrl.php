<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Service;

use c975L\UiBundle\Controller\Management\LegalModelController;
use c975L\UiBundle\Entity\Block;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

// "Edit this block" on a legal model opens its customization screen, null for others or unknown models
class LegalModelEditUrl
{
    public static function build(UrlGeneratorInterface $urlGenerator, LegalModelCatalog $catalog, Block $block): ?string
    {
        if ('legal_model' !== $block->getKind() || !$catalog->has((string) ($block->getData()['model'] ?? ''))) {
            return null;
        }

        return $urlGenerator->generate(LegalModelController::CUSTOMIZE_ROUTE, ['block' => $block->getId()]);
    }
}
