<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests;

use c975L\ConfigBundle\c975LConfigBundle;
use c975L\ConfigBundle\Contract\UserInterface;
use c975L\ConfigBundle\DependencyInjection\Compiler\DeclaredUrlsHealthCheckPass;
use c975L\ConfigBundle\DependencyInjection\Compiler\RolePreviewRoleVoterPass;
use c975L\ConfigBundle\DependencyInjection\Compiler\TaggedInterfacePass;
use c975L\ConfigBundle\EventSubscriber\CspNonceCookieSubscriber;
use c975L\ConfigBundle\Management\AlertProviderInterface;
use c975L\ConfigBundle\Management\ContentOffenceLocatorInterface;
use c975L\ConfigBundle\Management\DashboardWidgetProviderInterface;
use c975L\ConfigBundle\Management\DevProfilePathProviderInterface;
use c975L\ConfigBundle\Management\EssentialActionProviderInterface;
use c975L\ConfigBundle\Management\ExportProviderInterface;
use c975L\ConfigBundle\Management\GuidedProjectProviderInterface;
use c975L\ConfigBundle\Management\ImportProviderInterface;
use c975L\ConfigBundle\Management\LinkableRouteProviderInterface;
use c975L\ConfigBundle\Management\MenuProviderInterface;
use c975L\ConfigBundle\Management\ProcedureProviderInterface;
use c975L\ConfigBundle\Management\ShortcutProviderInterface;
use c975L\ConfigBundle\Management\SitemapProviderInterface;
use c975L\ConfigBundle\Management\WhatsNewProviderInterface;
use c975L\ConfigBundle\Scheduler\MaintenanceTaskProviderInterface;
use c975L\ConfigBundle\Service\ConfigService;
use c975L\ConfigBundle\Test\SessionStartRecorder;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\ExtensionInterface;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

class c975LConfigBundleTest extends TestCase
{
    // Each provider mechanism (menu, whatsnew, alert, shortcut, linkable route) needs its own interface -> tag compiler pass; this exercises the passes end-to-end (via addCompilerPass + container compilation) rather than just asserting on pass count/type, since that's what actually breaks silently if an interface/tag pairing is ever mistyped
    public function testBuildRegistersACompilerPassTaggingServicesForEachProviderInterface(): void
    {
        $container = new ContainerBuilder();
        $container->register('menu_provider', c975LConfigBundleTestMenuProviderFixture::class);
        $container->register('whatsnew_provider', c975LConfigBundleTestWhatsNewProviderFixture::class);
        $container->register('alert_provider', c975LConfigBundleTestAlertProviderFixture::class);
        $container->register('shortcut_provider', c975LConfigBundleTestShortcutProviderFixture::class);
        $container->register('import_provider', c975LConfigBundleTestImportProviderFixture::class);
        $container->register('export_provider', c975LConfigBundleTestExportProviderFixture::class);
        $container->register('procedure_provider', c975LConfigBundleTestProcedureProviderFixture::class);
        $container->register('linkable_route_provider', c975LConfigBundleTestLinkableRouteProviderFixture::class);
        $container->register('essential_action_provider', c975LConfigBundleTestEssentialActionProviderFixture::class);
        $container->register('dashboard_widget_provider', c975LConfigBundleTestDashboardWidgetProviderFixture::class);
        $container->register('sitemap_provider', c975LConfigBundleTestSitemapProviderFixture::class);
        $container->register('maintenance_task_provider', c975LConfigBundleTestMaintenanceTaskProviderFixture::class);
        $container->register('dev_profile_path_provider', c975LConfigBundleTestDevProfilePathProviderFixture::class);
        $container->register('guided_project_provider', c975LConfigBundleTestGuidedProjectProviderFixture::class);
        $container->register('content_offence_locator', c975LConfigBundleTestContentOffenceLocatorFixture::class);

        new c975LConfigBundle()->build($container);

        foreach ($container->getCompilerPassConfig()->getBeforeOptimizationPasses() as $pass) {
            if ($pass instanceof TaggedInterfacePass) {
                $pass->process($container);
            }
        }

        $this->assertTrue($container->getDefinition('menu_provider')->hasTag('c975l.management_menu_provider'));
        $this->assertTrue($container->getDefinition('whatsnew_provider')->hasTag('c975l.whatsnew_provider'));
        $this->assertTrue($container->getDefinition('alert_provider')->hasTag('c975l.alert_provider'));
        $this->assertTrue($container->getDefinition('shortcut_provider')->hasTag('c975l.shortcut_provider'));
        $this->assertTrue($container->getDefinition('import_provider')->hasTag('c975l.import_provider'));
        $this->assertTrue($container->getDefinition('export_provider')->hasTag('c975l.export_provider'));
        $this->assertTrue($container->getDefinition('procedure_provider')->hasTag('c975l.procedure_provider'));
        $this->assertTrue($container->getDefinition('linkable_route_provider')->hasTag('c975l.linkable_route_provider'));
        $this->assertTrue($container->getDefinition('essential_action_provider')->hasTag('c975l.essential_action_provider'));
        $this->assertTrue($container->getDefinition('dashboard_widget_provider')->hasTag('c975l.dashboard_widget_provider'));
        $this->assertTrue($container->getDefinition('sitemap_provider')->hasTag('c975l.sitemap_provider'));
        $this->assertTrue($container->getDefinition('maintenance_task_provider')->hasTag('c975l.maintenance_task_provider'));
        // Registered in every environment even though every implementation is #[When('dev')], the pass simply having nothing to tag in prod
        $this->assertTrue($container->getDefinition('dev_profile_path_provider')->hasTag('c975l.dev_profile_path_provider'));
        $this->assertTrue($container->getDefinition('guided_project_provider')->hasTag('c975l.guided_project_provider'));
        // Tagged like every other provider, ContentOffenceLocatorRegistry receiving whatever the installed bundles contribute
        $this->assertTrue($container->getDefinition('content_offence_locator')->hasTag('c975l.content_offence_locator'));
    }

    // Not a TaggedInterfacePass: it builds one health-check service per sitemap provider found, so it has to be registered on its own
    public function testBuildRegistersTheDeclaredUrlsHealthCheckPass(): void
    {
        $container = new ContainerBuilder();

        new c975LConfigBundle()->build($container);

        $passes = array_filter(
            $container->getCompilerPassConfig()->getBeforeOptimizationPasses(),
            static fn (object $pass) => $pass instanceof DeclaredUrlsHealthCheckPass
        );

        $this->assertCount(1, $passes);
    }

    // The role voter RolePreviewRoleVoter stands in for depends on the site's role_hierarchy, so the choice is left to a pass rather than to a fixed #[AsDecorator]
    public function testBuildRegistersTheRolePreviewRoleVoterPass(): void
    {
        $container = new ContainerBuilder();

        new c975LConfigBundle()->build($container);

        $passes = array_filter(
            $container->getCompilerPassConfig()->getBeforeOptimizationPasses(),
            static fn (object $pass) => $pass instanceof RolePreviewRoleVoterPass
        );

        $this->assertCount(1, $passes);
    }

    // Mirrors how Symfony's own kernel invokes it (BundleExtension::load() builds the ContainerConfigurator and calls loadExtension() for us), so this also validates that config/services.yaml itself parses and wires without error
    public function testLoadExtensionImportsServicesYaml(): void
    {
        $container = new ContainerBuilder();

        new c975LConfigBundle()->getContainerExtension()->load([], $container);

        $this->assertTrue($container->hasDefinition(ConfigService::class));
    }

    // The recorder a site's functional tests read is a listener of the test container only, never shipped to production
    public function testLoadExtensionRegistersTheSessionStartRecorderInTheTestEnvironmentOnly(): void
    {
        foreach (['test' => true, 'prod' => false] as $environment => $registered) {
            $container = new ContainerBuilder();
            $container->setParameter('kernel.environment', $environment);

            new c975LConfigBundle()->getContainerExtension()->load([], $container);

            $this->assertSame($registered, $container->hasDefinition(SessionStartRecorder::class), $environment);
        }
    }

    // The bundle's own JS/CSS (assets/controllers-admin.js) only reaches AssetMapper through this path registration
    public function testPrependExtensionRegistersTheBundleAssetMapperPath(): void
    {
        $container = new ContainerBuilder();

        new c975LConfigBundle()->prependExtension($this->createStub(ContainerConfigurator::class), $container);

        $paths = $container->getExtensionConfig('framework')[0]['asset_mapper']['paths'];
        $this->assertSame(['@c975l/config-bundle'], array_values($paths));
        $this->assertSame(\dirname(__DIR__) . '/assets', realpath(array_key_first($paths)));
    }

    // The front limiter and its store, prepended so the 18 sites installing the bundle declare neither - RateLimitListener takes "@limiter.c975l_front_request", which only exists if this names it
    public function testPrependExtensionDeclaresTheFrontLimiterAndItsOwnStore(): void
    {
        $container = new ContainerBuilder();

        new c975LConfigBundle()->prependExtension($this->createStub(ContainerConfigurator::class), $container);

        $framework = $container->getExtensionConfig('framework')[0];
        $this->assertSame(
            ['policy' => 'sliding_window', 'limit' => 60, 'interval' => '10 seconds', 'cache_pool' => 'c975l.rate_limiter'],
            $framework['rate_limiter']['c975l_front_request'],
        );
        // Pinned to the filesystem rather than left to cache.app: sparing the database a connection under a burst is the entire reason the limiter exists
        $this->assertSame(['adapter' => 'cache.adapter.filesystem'], $framework['cache']['pools']['c975l.rate_limiter']);
    }

    // The ceiling on wrong login codes per account, which LoginCode takes as "@limiter.c975l_login_code"
    public function testPrependExtensionDeclaresTheLoginCodeLimiter(): void
    {
        $container = new ContainerBuilder();

        new c975LConfigBundle()->prependExtension($this->createStub(ContainerConfigurator::class), $container);

        $this->assertSame(
            ['policy' => 'fixed_window', 'limit' => 20, 'interval' => '24 hours', 'cache_pool' => 'c975l.rate_limiter'],
            $container->getExtensionConfig('framework')[0]['rate_limiter']['c975l_login_code'],
        );
    }

    // A functional suite drives its whole run from one address, so the ceiling meant for a scraper would answer 429 to the tests themselves
    public function testPrependExtensionLiftsTheFrontLimiterCeilingInTheTestEnvironment(): void
    {
        $container = new ContainerBuilder();
        $container->setParameter('kernel.environment', 'test');

        new c975LConfigBundle()->prependExtension($this->createStub(ContainerConfigurator::class), $container);

        $limiter = $container->getExtensionConfig('framework')[0]['rate_limiter']['c975l_front_request'];
        $this->assertSame('no_limit', $limiter['policy']);
        // The store and the numbers stay declared, so the only thing "test" changes is whether a request is ever refused
        $this->assertSame(60, $limiter['limit']);
        $this->assertSame('c975l.rate_limiter', $limiter['cache_pool']);
    }

    // What lets every c975L entity relate to Contract\UserInterface while Doctrine actually joins the application's own User
    public function testPrependExtensionMapsTheUserInterfaceOntoTheApplicationUserEntity(): void
    {
        $container = new ContainerBuilder();
        $container->registerExtension(new c975LConfigBundleTestDoctrineExtensionFixture());

        new c975LConfigBundle()->prependExtension($this->createStub(ContainerConfigurator::class), $container);

        $this->assertSame(
            [['orm' => ['resolve_target_entities' => [UserInterface::class => \App\Entity\User::class]]]],
            $container->getExtensionConfig('doctrine')
        );
    }

    // A bundle checkout running its own tests has no DoctrineBundle registered, and the mapping must not be prepended for an extension that isn't there
    public function testPrependExtensionSkipsTheDoctrineMappingWithoutTheDoctrineExtension(): void
    {
        $container = new ContainerBuilder();

        new c975LConfigBundle()->prependExtension($this->createStub(ContainerConfigurator::class), $container);

        $this->assertSame([], $container->getExtensionConfig('doctrine'));
    }

    // The whole guarantee behind the nonce: the cookie is signed, so a value the server never issued is dropped before CookieNonceGenerator reads it. Both names are listed, the secure one carrying the "__Host-" prefix and this config having no request to pick from
    public function testPrependExtensionSignsBothNonceCookieNames(): void
    {
        $container = new ContainerBuilder();
        $container->registerExtension(new c975LConfigBundleTestNelmioSecurityExtensionFixture());

        new c975LConfigBundle()->prependExtension($this->createStub(ContainerConfigurator::class), $container);

        $signedCookie = $container->getExtensionConfig('nelmio_security')[0]['signed_cookie'];
        $this->assertSame([CspNonceCookieSubscriber::COOKIE_NAME, CspNonceCookieSubscriber::COOKIE_NAME_SECURE], $signedCookie['names']);
        // Stated rather than left to the default, which nelmio/security-bundle deprecates since 3.4 and changes in 4.0 - every consuming app would otherwise collect that deprecation for a config it never wrote
        $this->assertSame('sha256', $signedCookie['hash_algo']);
    }

    // NelmioSecurityBundle stays optional, and prepending for an extension that isn't there fails the container outright
    public function testPrependExtensionSkipsTheSignedCookieWithoutTheNelmioExtension(): void
    {
        $container = new ContainerBuilder();

        new c975LConfigBundle()->prependExtension($this->createStub(ContainerConfigurator::class), $container);

        $this->assertSame([], $container->getExtensionConfig('nelmio_security'));
    }

    // Scheduled tasks stay in the scheduler worker rather than following the "async" route of their RunCommandMessage, and the choice Symfony 8.2 asks for is made once for every site
    public function testPrependExtensionKeepsScheduledTasksOffTheMessengerRouting(): void
    {
        $container = new ContainerBuilder();
        $container->registerExtension(new c975LConfigBundleTestSchedulerExtensionFixture());

        new c975LConfigBundle()->prependExtension($this->createStub(ContainerConfigurator::class), $container);

        $this->assertSame([['use_messenger_routing' => false]], $container->getExtensionConfig('scheduler'));
    }

    // A bundle checkout running its own tests has no SchedulerBundle, and prepending for an extension that isn't there fails the container outright
    public function testPrependExtensionSkipsTheSchedulerWithoutItsExtension(): void
    {
        $container = new ContainerBuilder();

        new c975LConfigBundle()->prependExtension($this->createStub(ContainerConfigurator::class), $container);

        $this->assertSame([], $container->getExtensionConfig('scheduler'));
    }

    public function testGetPathReturnsTheBundleRootDirectory(): void
    {
        $bundle = new c975LConfigBundle();

        $this->assertSame(\dirname(__DIR__), $bundle->getPath());
    }
}

// Stands in for DoctrineBundle's extension, only its alias mattering to prependExtension()
class c975LConfigBundleTestDoctrineExtensionFixture implements ExtensionInterface
{
    public function load(array $configs, ContainerBuilder $container): void
    {
    }

    public function getAlias(): string
    {
        return 'doctrine';
    }
}

// Stands in for NelmioSecurityBundle's extension, only its alias mattering to prependExtension()
class c975LConfigBundleTestNelmioSecurityExtensionFixture implements ExtensionInterface
{
    public function load(array $configs, ContainerBuilder $container): void
    {
    }

    public function getAlias(): string
    {
        return 'nelmio_security';
    }
}

// Stands in for SchedulerBundle's extension, only its alias mattering to prependExtension()
class c975LConfigBundleTestSchedulerExtensionFixture implements ExtensionInterface
{
    public function load(array $configs, ContainerBuilder $container): void
    {
    }

    public function getAlias(): string
    {
        return 'scheduler';
    }
}

// Own PSR-4 files (see TaggedInterfacePassTest for why): a class only ever defined as a side effect inside a test method can't be reflected by a consuming app's attribute route loader
class c975LConfigBundleTestMenuProviderFixture implements MenuProviderInterface
{
    public function getMenuSection(): array
    {
        return [];
    }

    public function getMenus(): array
    {
        return [];
    }

    public function getLinks(): array
    {
        return [];
    }
}

class c975LConfigBundleTestWhatsNewProviderFixture implements WhatsNewProviderInterface
{
    public function getEntries(): array
    {
        return [];
    }
}

class c975LConfigBundleTestAlertProviderFixture implements AlertProviderInterface
{
    public function getAlerts(): array
    {
        return [];
    }
}

class c975LConfigBundleTestShortcutProviderFixture implements ShortcutProviderInterface
{
    public function getShortcuts(): array
    {
        return [];
    }
}

class c975LConfigBundleTestImportProviderFixture implements ImportProviderInterface
{
    public function supportsImport(string $kind): bool
    {
        return false;
    }

    public function import(array $items, ?string $filesDir = null): array
    {
        return ['created' => 0, 'updated' => 0];
    }
}

class c975LConfigBundleTestExportProviderFixture implements ExportProviderInterface
{
    public function getKind(): string
    {
        return 'test_kind';
    }

    public function exportAll(): array
    {
        return ['items' => [], 'files' => []];
    }
}

class c975LConfigBundleTestLinkableRouteProviderFixture implements LinkableRouteProviderInterface
{
    public function getLinkableRoutes(): array
    {
        return [];
    }
}

class c975LConfigBundleTestProcedureProviderFixture implements ProcedureProviderInterface
{
    public function getProcedures(): array
    {
        return [];
    }
}

class c975LConfigBundleTestEssentialActionProviderFixture implements EssentialActionProviderInterface
{
    public function getEssentialActions(): array
    {
        return [];
    }
}

class c975LConfigBundleTestDashboardWidgetProviderFixture implements DashboardWidgetProviderInterface
{
    public function getDashboardWidgets(): array
    {
        return [];
    }
}

class c975LConfigBundleTestSitemapProviderFixture implements SitemapProviderInterface
{
    public function getSitemapName(): string
    {
        return 'test';
    }

    public function getUrls(): array
    {
        return [];
    }
}

class c975LConfigBundleTestMaintenanceTaskProviderFixture implements MaintenanceTaskProviderInterface
{
    public function getMaintenanceTasks(): array
    {
        return [];
    }
}

class c975LConfigBundleTestDevProfilePathProviderFixture implements DevProfilePathProviderInterface
{
    public function getPaths(): array
    {
        return [];
    }
}

class c975LConfigBundleTestGuidedProjectProviderFixture implements GuidedProjectProviderInterface
{
    public function getGuidedProjects(): array
    {
        return [];
    }
}

class c975LConfigBundleTestContentOffenceLocatorFixture implements ContentOffenceLocatorInterface
{
    public function supports(object $source): bool
    {
        return false;
    }

    public function locateImage(object $source, string $src): ?array
    {
        return null;
    }

    public function locateLink(object $source, string $href): ?array
    {
        return null;
    }
}
