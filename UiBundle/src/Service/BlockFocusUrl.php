<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Service;

use c975L\UiBundle\Entity\Block;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGeneratorInterface;

// EasyAdmin edit URL for a Block's owner jumping to its row, static so it can be shared across bundles
class BlockFocusUrl
{
    // $extra carries the query parameters the owning bundle adds to its edit screen - the language a page is being read in, say, which only that bundle names
    /** @param array<string, string|int> $extra */
    public static function build(AdminUrlGeneratorInterface $adminUrlGenerator, string $crudControllerFqcn, ?int $entityId, ?Block $block = null, array $extra = []): string
    {
        $urlGenerator = $adminUrlGenerator
            ->unsetAll()
            ->setController($crudControllerFqcn)
            ->setAction(Action::EDIT)
            ->setEntityId($entityId);

        if (null !== $block) {
            $urlGenerator->set('focusBlock', $block->getId());
        }

        foreach ($extra as $name => $value) {
            $urlGenerator->set($name, $value);
        }

        return $urlGenerator->generateUrl();
    }
}
