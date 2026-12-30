<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\DependencyInjection\Compiler;

use c975L\ConfigBundle\Attribute\AsHealthCheck;
use c975L\ConfigBundle\Management\ContentQualityAnalyzer;
use c975L\ConfigBundle\Management\DeclaredUrlsHealthCheckProvider;
use c975L\ConfigBundle\Management\SelfCheckedSitemapProviderInterface;
use c975L\ConfigBundle\Management\SitemapProviderInterface;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;

// One health check per SitemapProviderInterface, found by interface so compiler pass order does not matter
class DeclaredUrlsHealthCheckPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        if (!$container->has(ContentQualityAnalyzer::class)) {
            return;
        }

        foreach ($container->getDefinitions() as $id => $definition) {
            // Skips abstract and synthetic definitions, referencing which would break compilation or check nothing
            if ($definition->isAbstract() || $definition->isSynthetic()) {
                continue;
            }

            $class = $definition->getClass();
            if (!$class || !$this->isDeclaredUrlSource($class)) {
                continue;
            }

            $container->setDefinition(
                'c975l.site.declared_urls_health_check.' . $this->suffix($class),
                new Definition(DeclaredUrlsHealthCheckProvider::class)
                    ->setArguments([new Reference($id), new Reference(ContentQualityAnalyzer::class), $this->frequencyOf($class)])
                    ->addTag('c975l.health_check_provider'),
            );
        }
    }

    // Cadence read from each bundle's sitemap provider, so new heavy sitemaps declare it themselves
    private function frequencyOf(string $class): string
    {
        try {
            $attributes = new \ReflectionClass($class)->getAttributes(AsHealthCheck::class);
        } catch (\Throwable) {
            return AsHealthCheck::FREQUENCY_WEEKLY;
        }

        return $attributes ? $attributes[0]->newInstance()->frequency : AsHealthCheck::FREQUENCY_WEEKLY;
    }

    // Sitemaps with their own check opt out via SelfCheckedSitemapProviderInterface, avoiding bundle dependencies
    private function isDeclaredUrlSource(string $class): bool
    {
        try {
            if (is_subclass_of($class, SelfCheckedSitemapProviderInterface::class)) {
                return false;
            }
        } catch (\Throwable) {
            return false;
        }

        try {
            // Same guard as ConfigBundle's TaggedInterfacePass: a vendor service can reference a class whose interfaces come from a require-dev-only package, absent in prod
            return is_subclass_of($class, SitemapProviderInterface::class);
        } catch (\Throwable) {
            return false;
        }
    }

    // Only used to keep the generated service ids apart and readable - the kind the dashboard shows comes from the sitemap provider itself, at runtime (see DeclaredUrlsHealthCheckProvider::getKind())
    private function suffix(string $class): string
    {
        return strtolower(str_replace('\\', '_', $class));
    }
}
