<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\DependencyInjection\Compiler;

use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

// Trims "c975l_ui.build_dir" once here, since a trailing slash lost the "?v=mtime" of generated stylesheets
class BuildDirPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        $buildDir = trim((string) $container->getParameter('c975l_ui.build_dir'), '/');

        if ('' === $buildDir) {
            throw new \InvalidArgumentException('The "c975l_ui.build_dir" parameter must name a directory under public/, not be empty.');
        }

        $container->setParameter('c975l_ui.build_dir', $buildDir);
    }
}
