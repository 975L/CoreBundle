<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Registry;

use c975L\UiBundle\Contract\FormActionInterface;
use c975L\UiBundle\DependencyInjection\Compiler\ProviderPass;
use c975L\UiBundle\Registry\FormActionRegistry;
use c975L\UiBundle\Service\SendEmailFormAction;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Reference;

class FormActionRegistryTest extends TestCase
{
    private function createProvider(string $key): FormActionInterface
    {
        $provider = $this->createStub(FormActionInterface::class);
        $provider->method('getKey')->willReturn($key);

        return $provider;
    }

    public function testHasReturnsFalseWhenNoProviderRegisteredTheKey(): void
    {
        $registry = new FormActionRegistry();

        $this->assertFalse($registry->has('send_email'));
    }

    public function testGetThrowsWhenNoProviderRegisteredTheKey(): void
    {
        $registry = new FormActionRegistry();

        $this->expectException(\InvalidArgumentException::class);
        $registry->get('send_email');
    }

    public function testHasAndGetReflectActionsFromProviders(): void
    {
        $registry = new FormActionRegistry();
        $action = $this->createProvider('send_email');
        $registry->addProvider($action);

        $this->assertTrue($registry->has('send_email'));
        $this->assertSame($action, $registry->get('send_email'));
    }

    // An app writes its own action under the key of the one a bundle ships, and gets it: its services come first in the container
    public function testTheFirstProviderOfAKeyKeepsIt(): void
    {
        $registry = new FormActionRegistry();
        $first = $this->createProvider('send_email');
        $registry->addProvider($first);
        $registry->addProvider($this->createProvider('send_email'));

        $this->assertSame($first, $registry->get('send_email'));
    }

    // The order the rule above rests on, checked on a real compilation rather than assumed: a bundle's extension is merged after what the app declares, whichever was registered first
    public function testTheContainerListsTheActionsOfTheAppBeforeTheOnesOfABundle(): void
    {
        $container = new ContainerBuilder();
        $container->registerExtension(new class extends Extension {
            // Declares the bundle's own action
            public function load(array $configs, ContainerBuilder $container): void
            {
                $container->register('bundle.action', SendEmailFormAction::class);
            }

            // Names the extension
            public function getAlias(): string
            {
                return 'bundle';
            }
        });
        $container->loadFromExtension('bundle');
        $container->register(FormActionRegistry::class);
        $container->register('app.action', $this->createProvider('send_email')::class);

        $container->getCompiler()->getPassConfig()->getMergePass()->process($container);
        new ProviderPass(FormActionInterface::class, FormActionRegistry::class)->process($container);

        $this->assertEquals(
            [['addProvider', [new Reference('app.action')]], ['addProvider', [new Reference('bundle.action')]]],
            $container->getDefinition(FormActionRegistry::class)->getMethodCalls(),
        );
    }
}
