<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\DependencyInjection\Compiler;

use c975L\ConfigBundle\DependencyInjection\Compiler\ChildUserProviderPass;
use c975L\ConfigBundle\Security\ChildProfileLoader;
use c975L\ConfigBundle\Security\ChildUserProvider;
use c975L\ConfigBundle\Tests\Fixtures\UserStub;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\ContainerBuilder;

class ChildUserProviderPassTest extends TestCase
{
    // The "entity" provider of the site's users decorated, any other provider left as it is
    public function testDecoratesTheProviderOfTheSiteUsers(): void
    {
        $container = $this->container(true);
        new ChildUserProviderPass()->process($container);

        $decorator = $container->getDefinition('security.user.provider.concrete.app_user_provider.c975l_child');
        $this->assertSame(ChildUserProvider::class, $decorator->getClass());
        $this->assertSame('security.user.provider.concrete.app_user_provider', $decorator->getDecoratedService()[0]);
        $this->assertFalse($container->hasDefinition('security.user.provider.concrete.other.c975l_child'));
        $this->assertFalse($container->hasDefinition('security.user.provider.concrete.memory.c975l_child'));
    }

    // Nothing decorated when the bundle's loader is not there
    public function testDoesNothingWithoutTheLoader(): void
    {
        $container = $this->container(false);
        new ChildUserProviderPass()->process($container);

        $this->assertFalse($container->hasDefinition('security.user.provider.concrete.app_user_provider.c975l_child'));
    }

    // An entity provider of the site's users, one of another class, one not from Doctrine, the loader there or not
    private function container(bool $loader): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->setDefinition('security.user.provider.concrete.app_user_provider', new ChildDefinition('doctrine.orm.security.user.provider'))->setArguments([UserStub::class, 'email']);
        $container->setDefinition('security.user.provider.concrete.other', new ChildDefinition('doctrine.orm.security.user.provider'))->setArguments([\stdClass::class, 'email']);
        $container->register('security.user.provider.concrete.memory', \stdClass::class)->setArguments([UserStub::class]);
        if ($loader) {
            $container->register(ChildProfileLoader::class, ChildProfileLoader::class);
        }

        return $container;
    }
}
