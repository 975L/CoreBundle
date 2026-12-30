<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\DependencyInjection\Compiler;

use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

// Auto-tags every service implementing $interface with $tag, so it's collected by a !tagged_iterator (one instance per provider mechanism, see c975LConfigBundle::build())
class TaggedInterfacePass implements CompilerPassInterface
{
    public function __construct(
        private readonly string $interface,
        private readonly string $tag,
    ) {
    }

    public function process(ContainerBuilder $container): void
    {
        foreach ($container->getDefinitions() as $definition) {
            $class = $definition->getClass();
            if (!$class) {
                continue;
            }

            // Skips abstract _instanceof children, which cannot be tagged, the real service being tagged anyway
            if ($definition->isAbstract()) {
                continue;
            }

            try {
                // Some vendor services need interfaces from require-dev packages absent in prod with --no-dev
                if (is_subclass_of($class, $this->interface)) {
                    $definition->addTag($this->tag);
                }
            } catch (\Throwable) {
                continue;
            }
        }
    }
}
