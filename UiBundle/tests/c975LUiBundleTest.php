<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests;

use c975L\UiBundle\c975LUiBundle;
use c975L\UiBundle\DependencyInjection\Compiler\ProviderPass;
use c975L\UiBundle\Migrations\Version20261217100000;
use c975L\UiBundle\Service\MapProviderResolver;
use c975L\UiBundle\Video\VideoPlatform;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\ExtensionInterface;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\DependencyInjection\Reference;
use Vich\UploaderBundle\Templating\Helper\UploaderHelper;
use Vich\UploaderBundle\Templating\Helper\UploaderHelperInterface;

class c975LUiBundleTest extends TestCase
{
    // CaptchaType's widget only ever appears in public forms, rendered by plain Twig, so it goes through the app-wide twig.form_themes config (unlike the admin themes, which EasyAdmin ignores - see FormThemeRegistry)
    public function testPrependExtensionRegistersTheCaptchaFormTheme(): void
    {
        $container = new ContainerBuilder();
        $container->registerExtension($this->extension('twig'));

        new c975LUiBundle()->prependExtension($this->createStub(ContainerConfigurator::class), $container);

        $config = $container->getExtensionConfig('twig');

        $this->assertSame(['@c975LUi/form/captcha_theme.html.twig'], $config[0]['form_themes']);
    }

    // An email carries no <link>, so its stylesheet has to travel inside the message: the namespace is what lets a bundle's own email layout source() the compiled emails.min.css before inlining it
    public function testPrependExtensionRegistersTheCompiledCssNamespace(): void
    {
        $container = new ContainerBuilder();
        $container->registerExtension($this->extension('twig'));

        new c975LUiBundle()->prependExtension($this->createStub(ContainerConfigurator::class), $container);

        $paths = $container->getExtensionConfig('twig')[0]['paths'];

        $this->assertSame(['c975LUiCss', 'Twig'], array_values($paths));
        $this->assertFileExists(array_key_first($paths) . '/emails.min.css', 'The namespace points at a directory holding no compiled emails.min.css.');
    }

    // The error pages are TwigBundle's own templates, the site's templates/bundles/TwigBundle coming first so it keeps overriding them
    public function testPrependExtensionRegistersTheErrorPagesAfterTheSiteOnes(): void
    {
        $projectDir = sys_get_temp_dir() . '/c975l-ui-' . uniqid();
        mkdir($projectDir . '/templates/bundles/TwigBundle', 0o777, true);
        $container = new ContainerBuilder();
        $container->setParameter('kernel.project_dir', $projectDir);
        $container->registerExtension($this->extension('twig'));

        new c975LUiBundle()->prependExtension($this->createStub(ContainerConfigurator::class), $container);

        $twigPaths = array_keys(array_filter($container->getExtensionConfig('twig')[0]['paths'], static fn (string $namespace): bool => 'Twig' === $namespace));
        $this->assertSame($projectDir . '/templates/bundles/TwigBundle', $twigPaths[0]);
        $this->assertFileExists($twigPaths[1] . '/Exception/error.html.twig');

        rmdir($projectDir . '/templates/bundles/TwigBundle');
        rmdir($projectDir . '/templates/bundles');
        rmdir($projectDir . '/templates');
        rmdir($projectDir);
    }

    // An app without TwigBundle (an API-only one, say) must still boot: prepending config for an unregistered extension throws
    public function testPrependExtensionSkipsTheFormThemeWithoutTwig(): void
    {
        $container = new ContainerBuilder();

        new c975LUiBundle()->prependExtension($this->createStub(ContainerConfigurator::class), $container);

        $this->assertSame([], $container->getExtensionConfig('twig'));
    }

    // The price conversion is played by every site's migrate, one class named rather than a directory that would have make:migration ask for a namespace
    public function testPrependExtensionRegistersTheDataMigrations(): void
    {
        $container = new ContainerBuilder();
        $container->registerExtension($this->extension('doctrine_migrations'));

        new c975LUiBundle()->prependExtension($this->createStub(ContainerConfigurator::class), $container);

        $this->assertSame([Version20261217100000::class], $container->getExtensionConfig('doctrine_migrations')[0]['migrations']);
        $this->assertArrayNotHasKey('migrations_paths', $container->getExtensionConfig('doctrine_migrations')[0]);
    }

    // A site without DoctrineMigrationsBundle must still boot
    public function testPrependExtensionSkipsTheMigrationsWithoutDoctrineMigrations(): void
    {
        $container = new ContainerBuilder();

        new c975LUiBundle()->prependExtension($this->createStub(ContainerConfigurator::class), $container);

        $this->assertSame([], $container->getExtensionConfig('doctrine_migrations'));
    }

    // The names other bundles' templates call |sanitize_html() with: a contract, declared where every site gets it
    public function testPrependExtensionRegistersTheTwoSanitizers(): void
    {
        $container = new ContainerBuilder();

        new c975LUiBundle()->prependExtension($this->createStub(ContainerConfigurator::class), $container);

        $sanitizers = $container->getExtensionConfig('framework')[0]['html_sanitizer']['sanitizers'];

        $this->assertSame(['c975l.rich', 'c975l.legal'], array_keys($sanitizers));
        $this->assertSame(c975LUiBundle::HTML_SANITIZERS, $sanitizers);
    }

    // The asset_mapper path is the one prepend that has no condition - framework is always there
    public function testPrependExtensionRegistersTheAssetMapperPath(): void
    {
        $container = new ContainerBuilder();

        new c975LUiBundle()->prependExtension($this->createStub(ContainerConfigurator::class), $container);

        $paths = $container->getExtensionConfig('framework')[0]['asset_mapper']['paths'];

        $this->assertSame(['@c975l/ui-bundle'], array_values($paths));
    }

    // FormController takes its limiter optionally, so a site that never declared one served registration and password reset unlimited - a default belongs here, where no site can forget it
    public function testPrependExtensionRegistersTheGenericFormRateLimiter(): void
    {
        $container = new ContainerBuilder();

        new c975LUiBundle()->prependExtension($this->createStub(ContainerConfigurator::class), $container);

        $limiter = $container->getExtensionConfig('framework')[0]['rate_limiter']['ui_form'];

        $this->assertSame('sliding_window', $limiter['policy']);
        $this->assertSame(5, $limiter['limit']);
        $this->assertSame('10 minutes', $limiter['interval']);
    }

    // RatingController takes its limiter optionally too, and its route is public and unauthenticated: with no default here, a site that declared nothing served the vote endpoint unlimited
    public function testPrependExtensionRegistersTheRatingRateLimiter(): void
    {
        $container = new ContainerBuilder();

        new c975LUiBundle()->prependExtension($this->createStub(ContainerConfigurator::class), $container);

        $limiter = $container->getExtensionConfig('framework')[0]['rate_limiter']['ui_rating'];

        $this->assertSame('sliding_window', $limiter['policy']);
        $this->assertSame(30, $limiter['limit']);
        $this->assertSame('10 minutes', $limiter['interval']);
    }

    // These ceilings are far tighter than the front limiter's, so a suite posting two reviews from one address would answer 429 to itself rather than to a scraper
    public function testPrependExtensionLiftsTheRateLimiterCeilingsInTheTestEnvironment(): void
    {
        $container = new ContainerBuilder();
        $container->setParameter('kernel.environment', 'test');

        new c975LUiBundle()->prependExtension($this->createStub(ContainerConfigurator::class), $container);

        $limiters = $container->getExtensionConfig('framework')[0]['rate_limiter'];

        foreach (['ui_form', 'ui_rating', 'ui_favorite', 'ui_ai_search', 'ui_ai_search_site', 'ui_review', 'ui_report', 'ui_form_acknowledgement'] as $name) {
            $this->assertSame('no_limit', $limiters[$name]['policy'], sprintf('The "%s" limiter still refuses under test.', $name));
        }

        // The numbers stay declared, so the only thing "test" changes is whether a request is ever refused
        $this->assertSame(5, $limiters['ui_form']['limit']);
        $this->assertSame('1 hour', $limiters['ui_review']['interval']);
    }

    // Each name is the contract with a controller's own "@?limiter.*" argument - a rename on either side silently restores the hole these defaults close
    public function testTheRateLimitersAreNamedAfterTheServicesTheControllersAskFor(): void
    {
        $container = new ContainerBuilder();

        new c975LUiBundle()->prependExtension($this->createStub(ContainerConfigurator::class), $container);

        $this->assertSame(['ui_form', 'ui_rating', 'ui_favorite', 'ui_ai_search', 'ui_ai_search_site', 'ui_review', 'ui_report', 'ui_form_acknowledgement'], array_keys($container->getExtensionConfig('framework')[0]['rate_limiter']));

        $services = file_get_contents(__DIR__ . '/../config/services.yaml');
        $this->assertStringContainsString(
            '@?limiter.ui_form',
            $services,
            'FormController no longer asks for limiter.ui_form, which is the name prepended here.'
        );
        $this->assertStringContainsString(
            '@?limiter.ui_rating',
            $services,
            'RatingController no longer asks for limiter.ui_rating, which is the name prepended here.'
        );
        $this->assertStringContainsString(
            '@?limiter.ui_favorite',
            $services,
            'FavoriteController no longer asks for limiter.ui_favorite, which is the name prepended here.'
        );
        $this->assertStringContainsString(
            '@?limiter.ui_report',
            $services,
            'ReportController no longer asks for limiter.ui_report, which is the name prepended here.'
        );
        $this->assertStringContainsString(
            '@?limiter.ui_ai_search',
            $services,
            'AiSearchController no longer asks for limiter.ui_ai_search, which is the name prepended here.'
        );
        $this->assertStringContainsString(
            '@?limiter.ui_ai_search_site',
            $services,
            'AiSearchController no longer asks for limiter.ui_ai_search_site, which is the name prepended here.'
        );
        $this->assertStringContainsString(
            '@?limiter.ui_form_acknowledgement',
            $services,
            'SendEmailFormAction no longer asks for limiter.ui_form_acknowledgement, which is the name prepended here.'
        );
    }

    // NelmioSecurityBundle registers its CSP listener under its own service id and aliases nothing on the class, so CspNonceProvider - which type-hints that class - cannot be autowired: a consuming app compiled a container until its first cache:clear, then died on "no such service exists"
    // Optional on top of explicit: that listener only exists once a site has configured a csp section, and a site without one must still boot
    public function testTheCspNonceProviderIsWiredOnNelmiosOwnServiceId(): void
    {
        $this->assertStringContainsString(
            "\$listener: '@?nelmio_security.csp_listener'",
            (string) file_get_contents(__DIR__ . '/../config/services.yaml'),
            'CspNonceProvider is left to autowiring again, which cannot resolve NelmioSecurityBundle\'s listener class.'
        );
    }

    // VichUploaderBundle registers no alias for its helper interface, so without this one a site lacking SiteBundle fails to compile MediaUrlExtension
    public function testTheVichUploaderHelperInterfaceIsAliased(): void
    {
        $this->assertStringContainsString(
            UploaderHelperInterface::class . ": '@" . UploaderHelper::class . "'",
            (string) file_get_contents(__DIR__ . '/../config/services.yaml'),
            'MediaUrlExtension autowires UploaderHelperInterface, which VichUploaderBundle leaves unaliased.'
        );
    }

    // Every entity of this bundle carrying an uploaded file needs its mapping declared here - Font's used to come from SiteBundle, which an app running Config + Ui plus a satellite bundle doesn't have, and an upload then died on "No mapping named site_font configured"
    public function testPrependExtensionRegistersAVichMappingForEveryUploadingEntity(): void
    {
        $container = new ContainerBuilder();
        $container->registerExtension($this->extension('vich_uploader'));

        new c975LUiBundle()->prependExtension($this->createStub(ContainerConfigurator::class), $container);

        $mappings = $container->getExtensionConfig('vich_uploader')[0]['mappings'];

        $this->assertSame(['block_media', 'site_font'], array_keys($mappings));
        $this->assertSame($mappings['block_media'], $mappings['site_font'], 'Both mappings store into public/ through the same namer.');
    }

    // An app without VichUploaderBundle must still boot: prepending config for an unregistered extension throws
    public function testPrependExtensionSkipsTheVichMappingsWithoutVich(): void
    {
        $container = new ContainerBuilder();

        new c975LUiBundle()->prependExtension($this->createStub(ContainerConfigurator::class), $container);

        $this->assertSame([], $container->getExtensionConfig('vich_uploader'));
    }

    // Both captcha compiler passes went away with karser/karser-recaptcha3-bundle - nothing may still reference them
    public function testBuildRegistersNoCaptchaCompilerPass(): void
    {
        $container = new ContainerBuilder();

        new c975LUiBundle()->build($container);

        $passes = array_map(
            static fn (object $pass): string => $pass::class,
            $container->getCompiler()->getPassConfig()->getBeforeOptimizationPasses()
        );

        $this->assertNotContains('c975L\UiBundle\DependencyInjection\Compiler\RecaptchaPass', $passes);
        $this->assertNotContains('c975L\UiBundle\DependencyInjection\Compiler\CspListenerPass', $passes);
    }

    // Every registry collecting providers, with the interface its addProvider() takes - the scripts' and stylesheets' have a tagged pass of their own
    /** @return iterable<string, array{class-string, class-string}> */
    public static function collectingRegistries(): iterable
    {
        foreach (glob(dirname(__DIR__) . '/src/Registry/*.php') ?: [] as $file) {
            $name = basename($file, '.php');
            $registry = 'c975L\UiBundle\Registry\\' . $name;
            if (1 === preg_match('/^(Script|Stylesheet)/', $name) || !method_exists($registry, 'addProvider')) {
                continue;
            }

            $type = new \ReflectionMethod($registry, 'addProvider')->getParameters()[0]->getType();

            yield $name => [$registry, $type instanceof \ReflectionNamedType ? $type->getName() : ''];
        }
    }

    // A registry left out of build() would leave its interface silently undiscovered
    #[DataProvider('collectingRegistries')]
    public function testBuildHandsEveryRegistryTheImplementationsOfItsInterface(string $registry, string $interface): void
    {
        $container = new ContainerBuilder();
        $container->register($registry);
        $container->register('app.provider', $this->createStub($interface)::class);

        new c975LUiBundle()->build($container);
        foreach ($container->getCompiler()->getPassConfig()->getBeforeOptimizationPasses() as $pass) {
            if ($pass instanceof ProviderPass) {
                $pass->process($container);
            }
        }

        $this->assertEquals([['addProvider', [new Reference('app.provider')]]], $container->getDefinition($registry)->getMethodCalls());
    }

    // A site builds its frame-src from this parameter rather than from a list copied out of the README, so declaring a platform never leaves it framed in development and blocked in production (see Video\VideoPlatform), and it is set while prepending so nelmio_security reads it even when bundles.php declares it before this bundle
    public function testPrependExtensionExposesTheVideoEmbedOriginsAsAParameter(): void
    {
        $container = new ContainerBuilder();

        new c975LUiBundle()->prependExtension($this->createStub(ContainerConfigurator::class), $container);

        $origins = $container->getParameter('c975l_ui.video.embed_origins');

        // A space-separated string, which is what a CSP directive is: an array could only be a whole config node, never one item of a sequence next to the site's own origins
        $this->assertSame(implode(' ', VideoPlatform::allCspOrigins()), $origins);
        $this->assertStringContainsString('https://www.youtube-nocookie.com', (string) $origins);
    }

    // Same reading for the map providers: a tile server an "img-src" refuses is an empty box in production, and the site names this parameter wherever its own policy needs it (see Map\MapProvider)
    public function testPrependExtensionExposesTheMapOriginsAsAParameter(): void
    {
        $container = new ContainerBuilder();

        new c975LUiBundle()->prependExtension($this->createStub(ContainerConfigurator::class), $container);

        $this->assertSame(implode(' ', MapProviderResolver::shippedOrigins()['img']), $container->getParameter('c975l_ui.map.img_origins'));
        $this->assertStringContainsString('https://tile.openstreetmap.org', (string) $container->getParameter('c975l_ui.map.img_origins'));

        // The tile server never reaches the script list: this bundle serves Leaflet itself, and a policy naming that host for scripts is the hole these three parameters exist to avoid
        $this->assertStringNotContainsString('openstreetmap', (string) $container->getParameter('c975l_ui.map.script_origins'));
        $this->assertSame('https://maps.googleapis.com', $container->getParameter('c975l_ui.map.script_origins'));
        $this->assertSame('https://tiles.openfreemap.org https://maps.googleapis.com', $container->getParameter('c975l_ui.map.connect_origins'));
    }

    // A bare extension, just enough for hasExtension() to answer true
    private function extension(string $alias): ExtensionInterface
    {
        return new readonly class ($alias) implements ExtensionInterface {
            public function __construct(private string $alias)
            {
            }

            public function load(array $configs, ContainerBuilder $container): void
            {
            }

            public function getNamespace(): string
            {
                return '';
            }

            public function getXsdValidationBasePath(): false
            {
                return false;
            }

            public function getAlias(): string
            {
                return $this->alias;
            }
        };
    }
}
