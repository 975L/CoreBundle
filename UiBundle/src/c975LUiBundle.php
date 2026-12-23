<?php

/*
 * (c) 2018: 975L <contact@975l.com>
 * (c) 2018: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle;

use c975L\UiBundle\Contract\AiSearchCardProviderInterface;
use c975L\UiBundle\Contract\BlockCacheTagProviderInterface;
use c975L\UiBundle\Contract\BlockEditUrlProviderInterface;
use c975L\UiBundle\Contract\BlockFixtureProviderInterface;
use c975L\UiBundle\Contract\BlockLocationProviderInterface;
use c975L\UiBundle\Contract\BlockOwnerResolverInterface;
use c975L\UiBundle\Contract\BundleWhatsNewProviderInterface;
use c975L\UiBundle\Contract\CacheInvalidatorInterface;
use c975L\UiBundle\Contract\CollectionSourceProviderInterface;
use c975L\UiBundle\Contract\DemoFixtureLinkerInterface;
use c975L\UiBundle\Contract\DemoFixtureProviderInterface;
use c975L\UiBundle\Contract\EmailAttachmentProviderInterface;
use c975L\UiBundle\Contract\EmailLayoutProviderInterface;
use c975L\UiBundle\Contract\EmailTemplateProviderInterface;
use c975L\UiBundle\Contract\FavoriteItemProviderInterface;
use c975L\UiBundle\Contract\FontProviderInterface;
use c975L\UiBundle\Contract\FormActionInterface;
use c975L\UiBundle\Contract\FormBlockDependencyProviderInterface;
use c975L\UiBundle\Contract\FormPageUrlProviderInterface;
use c975L\UiBundle\Contract\FormThemeProviderInterface;
use c975L\UiBundle\Contract\GalleryShowcaseProviderInterface;
use c975L\UiBundle\Contract\InternalLinkLocalizerInterface;
use c975L\UiBundle\Contract\LinkTargetProviderInterface;
use c975L\UiBundle\Contract\MediaUsageProviderInterface;
use c975L\UiBundle\Contract\PdfDocumentSourceInterface;
use c975L\UiBundle\Contract\PlaceholderMediaProviderInterface;
use c975L\UiBundle\Contract\ReviewReplyPublisherInterface;
use c975L\UiBundle\Contract\ReviewVerifierInterface;
use c975L\UiBundle\Contract\SameAsProviderInterface;
use c975L\UiBundle\DependencyInjection\Compiler\BlockRegistryPass;
use c975L\UiBundle\DependencyInjection\Compiler\BuildDirPass;
use c975L\UiBundle\DependencyInjection\Compiler\ProviderPass;
use c975L\UiBundle\DependencyInjection\Compiler\ScriptAdminRegistryPass;
use c975L\UiBundle\DependencyInjection\Compiler\ScriptRegistryPass;
use c975L\UiBundle\DependencyInjection\Compiler\StylesheetManagementRegistryPass;
use c975L\UiBundle\DependencyInjection\Compiler\StylesheetRegistryPass;
use c975L\UiBundle\DependencyInjection\Compiler\TwigCachePoolPass;
use c975L\UiBundle\Migrations\Version20261217100000;
use c975L\UiBundle\Namer\UiMediaNamer;
use c975L\UiBundle\Registry\AiSearchCardRegistry;
use c975L\UiBundle\Registry\BlockCacheTagRegistry;
use c975L\UiBundle\Registry\BlockEditUrlRegistry;
use c975L\UiBundle\Registry\BlockFixtureRegistry;
use c975L\UiBundle\Registry\BlockLocationRegistry;
use c975L\UiBundle\Registry\BlockOwnerRegistry;
use c975L\UiBundle\Registry\CacheInvalidatorRegistry;
use c975L\UiBundle\Registry\CollectionSourceRegistry;
use c975L\UiBundle\Registry\DemoFixtureLinkerRegistry;
use c975L\UiBundle\Registry\DemoFixtureRegistry;
use c975L\UiBundle\Registry\EmailAttachmentRegistry;
use c975L\UiBundle\Registry\EmailLayoutRegistry;
use c975L\UiBundle\Registry\EmailTemplateProviderRegistry;
use c975L\UiBundle\Registry\FavoriteItemRegistry;
use c975L\UiBundle\Registry\FontRegistry;
use c975L\UiBundle\Registry\FormActionRegistry;
use c975L\UiBundle\Registry\FormBlockDependencyRegistry;
use c975L\UiBundle\Registry\FormPageUrlRegistry;
use c975L\UiBundle\Registry\FormThemeRegistry;
use c975L\UiBundle\Registry\GalleryShowcaseRegistry;
use c975L\UiBundle\Registry\InternalLinkLocalizerRegistry;
use c975L\UiBundle\Registry\LinkTargetRegistry;
use c975L\UiBundle\Registry\MediaUsageRegistry;
use c975L\UiBundle\Registry\PdfDocumentRegistry;
use c975L\UiBundle\Registry\PlaceholderMediaRegistry;
use c975L\UiBundle\Registry\ReviewReplyRegistry;
use c975L\UiBundle\Registry\ReviewVerifierRegistry;
use c975L\UiBundle\Registry\SameAsRegistry;
use c975L\UiBundle\Registry\WhatsNewRegistry;
use c975L\UiBundle\Service\MapProviderResolver;
use c975L\UiBundle\Storage\NestedFileSystemStorage;
use c975L\UiBundle\Video\VideoPlatform;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

class c975LUiBundle extends AbstractBundle
{
    // What an editor's rich text may hold once on a page, whichever bundle prints it: |sanitize_html('c975l.rich'). Trix aligns a block through its "class" (see trix-editor.js) and no stylesheet of this ecosystem works without it, where the sanitizer's safe list leaves it out. "data-legal-id" is what legal-model-edit.js finds a section of a legal page by, read by nothing else. The head elements go too, the safe list keeping a <link> that would load a stylesheet. No input ceiling: the default of 20000 characters silently cuts a long text in two
    private const array RICH_SANITIZER = [
        'allow_safe_elements' => true,
        'drop_elements' => ['head', 'link', 'meta', 'title'],
        'allow_attributes' => ['class' => '*', 'data-legal-id' => '*'],
        'allowed_link_schemes' => ['http', 'https', 'mailto', 'tel'],
        'allow_relative_links' => true,
        'allowed_media_schemes' => ['http', 'https'],
        'allow_relative_medias' => true,
        'max_input_length' => -1,
    ];

    // Both names are a contract with the templates of the other bundles
    public const array HTML_SANITIZERS = [
        'c975l.rich' => self::RICH_SANITIZER,
        // The legal documents as a PDF, and for nothing else: a page in a browser goes through "c975l.rich", its links keeping their "rel". WeasyPrint reads off the disk and off the network as much as a browser would: "rel" dropped everywhere since rel="attachment" is what joins a file to the PDF, "srcset" since no url check reads it, and no media at all: a relative src is a path on the disk to WeasyPrint's base url, and no shipped model holds an image. FrameworkBundle reads an empty scheme list as "the defaults", "data:" among them, so that is said with a list holding no "data" and no host at all, which leaves nothing absolute
        'c975l.legal' => [
            ...self::RICH_SANITIZER,
            'drop_attributes' => ['rel' => '*', 'srcset' => '*'],
            'allowed_media_schemes' => ['https'],
            'allowed_media_hosts' => [],
            'allow_relative_medias' => false,
        ],
    ];

    // Each interface is auto-discovered with no tag, its implementations handed to the registry beside it
    // Each interface is discovered on its own, with no tag, and its implementations handed to the registry beside it
    public function build(ContainerBuilder $container): void
    {
        $container->addCompilerPass(new BlockRegistryPass());
        $container->addCompilerPass(new ProviderPass(EmailTemplateProviderInterface::class, EmailTemplateProviderRegistry::class));
        $container->addCompilerPass(new ProviderPass(BlockFixtureProviderInterface::class, BlockFixtureRegistry::class));
        $container->addCompilerPass(new ProviderPass(DemoFixtureProviderInterface::class, DemoFixtureRegistry::class));
        $container->addCompilerPass(new ProviderPass(DemoFixtureLinkerInterface::class, DemoFixtureLinkerRegistry::class));
        $container->addCompilerPass(new ProviderPass(PlaceholderMediaProviderInterface::class, PlaceholderMediaRegistry::class));
        $container->addCompilerPass(new ProviderPass(PdfDocumentSourceInterface::class, PdfDocumentRegistry::class));
        $container->addCompilerPass(new ProviderPass(BlockOwnerResolverInterface::class, BlockOwnerRegistry::class));
        $container->addCompilerPass(new ProviderPass(BlockCacheTagProviderInterface::class, BlockCacheTagRegistry::class));
        $container->addCompilerPass(new TwigCachePoolPass());
        $container->addCompilerPass(new ProviderPass(CacheInvalidatorInterface::class, CacheInvalidatorRegistry::class));
        $container->addCompilerPass(new ProviderPass(CollectionSourceProviderInterface::class, CollectionSourceRegistry::class));
        $container->addCompilerPass(new ProviderPass(FavoriteItemProviderInterface::class, FavoriteItemRegistry::class));
        $container->addCompilerPass(new ProviderPass(AiSearchCardProviderInterface::class, AiSearchCardRegistry::class));
        $container->addCompilerPass(new ProviderPass(GalleryShowcaseProviderInterface::class, GalleryShowcaseRegistry::class));
        $container->addCompilerPass(new ProviderPass(SameAsProviderInterface::class, SameAsRegistry::class));
        $container->addCompilerPass(new ProviderPass(ReviewReplyPublisherInterface::class, ReviewReplyRegistry::class));
        $container->addCompilerPass(new ProviderPass(ReviewVerifierInterface::class, ReviewVerifierRegistry::class));
        $container->addCompilerPass(new StylesheetRegistryPass());
        $container->addCompilerPass(new StylesheetManagementRegistryPass());
        $container->addCompilerPass(new ScriptRegistryPass());
        $container->addCompilerPass(new ScriptAdminRegistryPass());
        $container->addCompilerPass(new ProviderPass(BundleWhatsNewProviderInterface::class, WhatsNewRegistry::class));
        $container->addCompilerPass(new ProviderPass(MediaUsageProviderInterface::class, MediaUsageRegistry::class));
        $container->addCompilerPass(new ProviderPass(BlockEditUrlProviderInterface::class, BlockEditUrlRegistry::class));
        $container->addCompilerPass(new ProviderPass(BlockLocationProviderInterface::class, BlockLocationRegistry::class));
        $container->addCompilerPass(new ProviderPass(EmailLayoutProviderInterface::class, EmailLayoutRegistry::class));
        $container->addCompilerPass(new ProviderPass(EmailAttachmentProviderInterface::class, EmailAttachmentRegistry::class));
        $container->addCompilerPass(new ProviderPass(InternalLinkLocalizerInterface::class, InternalLinkLocalizerRegistry::class));
        $container->addCompilerPass(new ProviderPass(LinkTargetProviderInterface::class, LinkTargetRegistry::class));
        $container->addCompilerPass(new ProviderPass(FontProviderInterface::class, FontRegistry::class));
        $container->addCompilerPass(new ProviderPass(FormThemeProviderInterface::class, FormThemeRegistry::class));
        $container->addCompilerPass(new ProviderPass(FormActionInterface::class, FormActionRegistry::class));
        $container->addCompilerPass(new ProviderPass(FormPageUrlProviderInterface::class, FormPageUrlRegistry::class));
        $container->addCompilerPass(new ProviderPass(FormBlockDependencyProviderInterface::class, FormBlockDependencyRegistry::class));
        $container->addCompilerPass(new BuildDirPass());
    }

    public function prependExtension(ContainerConfigurator $configurator, ContainerBuilder $container): void
    {
        // Set here and not in loadExtension(): a parameter an extension sets while loading only exists for the extensions loaded after it, and nelmio_security, which reads these, comes first in most sites' bundles.php - prepending runs before any extension loads, whatever that order. Every origin the declared video platforms need framed, for a site to build its Content-Security-Policy from the registry rather than from a list copied out of a README - one entry of nelmio_security's frame-src (and of its child-src fallback), so declaring a new platform never leaves a site with an empty frame in production and none in development. A space-separated string rather than the array it is built from: a CSP directive is exactly that, and a parameter holding an array can only be a whole config node, never one item of a yaml sequence next to the site's own origins - which is the only way this is ever used. PHP callers read VideoPlatform::allCspOrigins() directly. A parameter rather than a prepended nelmio_security config: the app owns its policy, and a bundle silently widening someone's frame-src is exactly what a security header exists to prevent
        $container->setParameter('c975l_ui.video.embed_origins', implode(' ', VideoPlatform::allCspOrigins()));

        // Same reading for the map providers, on the directives a drawn map needs instead. One parameter per directive and not one blob for the three: a list holding a tile server and a script host at once would authorise scripts from that tile server the day a site named it in its "script-src", which is the opposite of what naming origins is for. The script list holds Google's host alone, this bundle serving Leaflet and MapLibre itself (public/js) - an OpenStreetMap site opens its policy to nobody
        $mapOrigins = MapProviderResolver::shippedOrigins();
        $container->setParameter('c975l_ui.map.img_origins', implode(' ', $mapOrigins['img']));
        $container->setParameter('c975l_ui.map.script_origins', implode(' ', $mapOrigins['script']));
        $container->setParameter('c975l_ui.map.connect_origins', implode(' ', $mapOrigins['connect']));

        // The ceilings below are lifted under "test", for the reason ConfigBundle's own comment states: a functional suite drives its whole run from one address, and these four are twenty times tighter than the front limiter - a site posting two reviews in one scenario would answer 429 to itself. hasParameter() guards the bundle's own tests, which prepend onto a bare ContainerBuilder holding no kernel parameter at all
        $testEnvironment = $container->hasParameter('kernel.environment') && 'test' === $container->getParameter('kernel.environment');

        $container->prependExtensionConfig('framework', [
            'asset_mapper' => [
                'paths' => [
                    __DIR__ . '/../assets' => '@c975l/ui-bundle',
                ],
            ],
            'html_sanitizer' => [
                'sanitizers' => self::HTML_SANITIZERS,
            ],
            // The limiter every generic Form shares, declared here rather than left to the consuming app: a Form built in the back office has no dedicated service of its own to bind a named limiter to, and FormController takes "@?limiter.ui_form" optionally, so a site that never declared it served its public forms - registration and password reset among them - with no limit at all, and nothing said so. An app declaring its own "ui_form" still decides, its config being merged over this one. Unguarded on purpose: symfony/rate-limiter is a hard dependency of this package, and an app that strips it anyway must fail on an unknown "rate_limiter" key rather than quietly lose the protection again
            'rate_limiter' => self::rateLimiters($testEnvironment),
        ]);

        // The admin form themes are NOT registered here: EasyAdmin renders every CRUD form with "... only", which ignores this config entirely (see FormThemeProviderInterface) - they are instead contributed to FormThemeRegistry via UiFormThemeProvider and picked up by ConfigBundle's DashboardController::configureCrud(). CaptchaType only ever appears in public forms, which are rendered by plain Twig, so the app-wide config is the right place for it (and what karser/karser-recaptcha3-bundle did for the widget this one replaces)
        if ($container->hasExtension('twig')) {
            // The error pages every site shares, as TwigBundle's own "@Twig/Exception" templates. A configured path is searched before a site's templates/bundles/TwigBundle, so that folder is named first, when the site has one, to keep it overriding these
            $errorPaths = [];
            $siteErrorPath = $container->hasParameter('kernel.project_dir') ? $container->getParameter('kernel.project_dir') . '/templates/bundles/TwigBundle' : '';
            if ('' !== $siteErrorPath && is_dir($siteErrorPath)) {
                $errorPaths[$siteErrorPath] = 'Twig';
            }
            $errorPaths[__DIR__ . '/../templates/bundles/TwigBundle'] = 'Twig';

            $container->prependExtensionConfig('twig', [
                'form_themes' => ['@c975LUi/form/captcha_theme.html.twig'],
                // Registers public/css as a Twig namespace so a compiled stylesheet can be embedded raw via source(). An email carries no <link>, its CSS having to travel inside the message itself: this is how a bundle's own email layout pulls emails.min.css in before inlining it
                'paths' => [
                    __DIR__ . '/../public/css' => 'c975LUiCss',
                    ...$errorPaths,
                ],
            ]);
        }

        // The data migrations a generated diff cannot write, named one class at a time rather than as a directory: a second migrations directory would have every site's make:migration ask which namespace to write into
        if ($container->hasExtension('doctrine_migrations')) {
            $container->prependExtensionConfig('doctrine_migrations', [
                'migrations' => [Version20261217100000::class],
            ]);
        }

        if ($container->hasExtension('vich_uploader')) {
            $container->prependExtensionConfig('vich_uploader', [
                // Lets namers (see UiMediaNamer/getVichMediaPath) return a path with subdirectories (e.g. "medias/site/block-article-42-xxx.webp") that is both the value stored in "filename" and the file's real location on disk - Vich's own storage silently flattens such paths on upload (see NestedFileSystemStorage for why).
                'storage' => '@' . NestedFileSystemStorage::class,
                'mappings' => [
                    'block_media' => [
                        'uri_prefix' => '',
                        'upload_destination' => '%kernel.project_dir%/public',
                        'namer' => UiMediaNamer::class,
                        'inject_on_load' => false,
                        'delete_on_update' => true,
                        'delete_on_remove' => true,
                    ],
                    // Admin-uploaded font files (ttf/woff/woff2), stored under public/medias/fonts (see Font::getVichMediaPath) - see FontCssListener for the generated @font-face rules
                    'site_font' => [
                        'uri_prefix' => '',
                        'upload_destination' => '%kernel.project_dir%/public',
                        'namer' => UiMediaNamer::class,
                        'inject_on_load' => false,
                        'delete_on_update' => true,
                        'delete_on_remove' => true,
                    ],
                ],
            ]);
        }
    }

    public function loadExtension(array $config, ContainerConfigurator $containerConfigurator, ContainerBuilder $containerBuilder): void
    {
        $containerConfigurator->import('../config/services.yaml');

        // Where the generated stylesheets go, relative to public/ - an app running a second context against its own database (a demo) sets its own, or each context's flush overwrites the other's theme and fonts. An app parameter wins over this one
        $containerBuilder->setParameter('c975l_ui.build_dir', 'bundles/build');

        // symfony/maker-bundle is dev-only in a consuming app - only wire MakeBlockCommand as a service when it's actually installed, instead of requiring it unconditionally
        if (class_exists(\Symfony\Bundle\MakerBundle\Maker\AbstractMaker::class)) {
            $containerConfigurator->import('../config/services_maker.yaml');
        }
    }

    #[\Override]
    public function getPath(): string
    {
        return \dirname(__DIR__);
    }

    // The limiters of the public routes this bundle serves, lifted under "test" where a functional suite drives its whole run from one address
    /** @return array<string, array{policy: string, limit: int, interval: string}> */
    private static function rateLimiters(bool $testEnvironment): array
    {
        $sliding = $testEnvironment ? 'no_limit' : 'sliding_window';
        $fixed = $testEnvironment ? 'no_limit' : 'fixed_window';

        return [
            'ui_form' => [
                'policy' => $sliding,
                'limit' => 5,
                'interval' => '10 minutes',
            ],
            // The public vote route (see RatingController), declared here for the same reason: it is served by this bundle and no site wires anything for it. Roomier than the form's - correcting a score, then rating the next book, is ordinary browsing, whereas five contact e-mails in ten minutes is not
            'ui_rating' => [
                'policy' => $sliding,
                'limit' => 30,
                'interval' => '10 minutes',
            ],
            // The wishlist's own routes (see FavoriteController), declared for the same reason. Roomier still than the vote's: putting five things aside, then coming back to the list, is one page of ordinary browsing
            'ui_favorite' => [
                'policy' => $sliding,
                'limit' => 60,
                'interval' => '10 minutes',
            ],
            // The site search (see AiSearchController), per caller: a visitor asks a handful of questions, not one every ten seconds
            'ui_ai_search' => [
                'policy' => $sliding,
                'limit' => 10,
                'interval' => '10 minutes',
            ],
            // And for the whole site, whatever the address: what bounds the bill of the site's own key when a crowd of addresses asks at once. A site expecting more raises it in its own config
            'ui_ai_search_site' => [
                'policy' => $fixed,
                'limit' => 300,
                'interval' => '1 day',
            ],
            // The public review form (see ReviewController), declared for the same reason. Far tighter than the three above: writing a review is a rare, deliberate act, and three an hour from one caller is already more than anyone has to say
            'ui_review' => [
                'policy' => $sliding,
                'limit' => 3,
                'interval' => '1 hour',
            ],
            // The public report form (see ReportController), declared for the same reason. A little roomier than the review's: a visitor reading a whole film may stop at several steps
            'ui_report' => [
                'policy' => $sliding,
                'limit' => 5,
                'interval' => '1 hour',
            ],
            // The acknowledgement a form sends to the address a visitor typed (see SendEmailFormAction), per address whoever types it: an address nobody proved to own is not sent more than a few a day
            'ui_form_acknowledgement' => [
                'policy' => $fixed,
                'limit' => 3,
                'interval' => '1 day',
            ],
        ];
    }
}
