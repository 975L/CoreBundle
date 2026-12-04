<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\DependencyInjection\Compiler;

use c975L\ConfigBundle\Contract\UserInterface;
use c975L\ConfigBundle\Security\ChildProfileLoader;
use c975L\ConfigBundle\Security\ChildUserProvider;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;

// Adds the children's profiles to each "entity" user provider of the site's own users, so a child signed in (see ChildLoginController) is reloaded from the session by the firewall and from the remember-me cookie, which both go through the providers. A provider declared through security.yaml would have to be named on every firewall once a second one exists: decorating the one the site already has leaves its security.yaml as it is
class ChildUserProviderPass implements CompilerPassInterface
{
    // What DoctrineBundle builds an "entity" provider from, the user class being its first own argument
    private const string ENTITY_PROVIDER = 'doctrine.orm.security.user.provider';

    private const string PREFIX = 'security.user.provider.concrete.';

    public function process(ContainerBuilder $container): void
    {
        if (!$container->has(ChildProfileLoader::class)) {
            return;
        }

        foreach ($container->getDefinitions() as $id => $definition) {
            if (str_starts_with($id, self::PREFIX) && $this->providesUsers($definition)) {
                $container->register($id . '.c975l_child', ChildUserProvider::class)
                    ->setDecoratedService($id)
                    ->setArguments([
                        new Reference($id . '.c975l_child.inner'),
                        new Reference(ChildProfileLoader::class),
                        new Reference(EntityManagerInterface::class),
                    ]);
            }
        }
    }

    // An "entity" provider of the site's users, the class every c975L bundle relates to
    private function providesUsers(Definition $definition): bool
    {
        $class = $definition->getArguments()[0] ?? null;

        return $definition instanceof ChildDefinition
            && self::ENTITY_PROVIDER === $definition->getParent()
            && \is_string($class)
            && is_a($class, UserInterface::class, true);
    }
}
