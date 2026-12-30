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
    // Editor rich text sanitizer 'c975l.rich': keeps "class" (Trix alignment) and "data-legal-id", drops head elements, no 20000-character input cap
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
        // PDF-only sanitizer: WeasyPrint reads disk and network, so "rel" (file attachment), "srcset", media and relative or "data:" urls are all excluded
        'c975l.legal' => [
            ...self::RICH_SANITIZER,
            'drop_attributes' => ['rel' => '*', 'srcset' => '*'],
            'allowed_media_schemes' => ['https'],
            'allowed_media_hosts' => [],
            'allow_relative_medias' => false,
        ],
    ];

    // Each interface is auto-discovered without a tag and its implementations are handed to the registry beside it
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
        // Set when prepending so nelmio_security sees it whatever bundles.php order; a space-separated frame-src parameter the app opts into, never widened by us
        $container->setParameter('c975l_ui.video.embed_origins', implode(' ', VideoPlatform::allCspOrigins()));

        // One CSP parameter per directive for map providers, so tile hosts never gain script-src; only Google is a script host, Leaflet and MapLibre being local
        $mapOrigins = MapProviderResolver::shippedOrigins();
        $container->setParameter('c975l_ui.map.img_origins', implode(' ', $mapOrigins['img']));
        $container->setParameter('c975l_ui.map.script_origins', implode(' ', $mapOrigins['script']));
        $container->setParameter('c975l_ui.map.connect_origins', implode(' ', $mapOrigins['connect']));

        // Rate limits are lifted under "test" since one address drives the suite; hasParameter() covers tests prepending onto a bare ContainerBuilder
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
            // Shared limiter for every generic Form, declared here so no public form goes unlimited; app config overrides it, and symfony/rate-limiter is required
            'rate_limiter' => self::rateLimiters($testEnvironment),
        ]);

        // Admin form themes are not registered here since EasyAdmin ignores this config (see UiFormThemeProvider); CaptchaType only appears in public forms
        if ($container->hasExtension('twig')) {
            // Shared error pages as "@Twig/Exception" templates; the site's templates/bundles/TwigBundle is listed first, when present, so it still overrides
            $errorPaths = [];
            $siteErrorPath = $container->hasParameter('kernel.project_dir') ? $container->getParameter('kernel.project_dir') . '/templates/bundles/TwigBundle' : '';
            if ('' !== $siteErrorPath && is_dir($siteErrorPath)) {
                $errorPaths[$siteErrorPath] = 'Twig';
            }
            $errorPaths[__DIR__ . '/../templates/bundles/TwigBundle'] = 'Twig';

            $container->prependExtensionConfig('twig', [
                'form_themes' => ['@c975LUi/form/captcha_theme.html.twig'],
                // Registers public/css as a Twig namespace so emails can inline compiled CSS via source(), since emails carry no <link>
                'paths' => [
                    __DIR__ . '/../public/css' => 'c975LUiCss',
                    ...$errorPaths,
                ],
            ]);
        }

        // Data migrations named one by one, as a second directory would make make:migration ask for a namespace on every site
        if ($container->hasExtension('doctrine_migrations')) {
            $container->prependExtensionConfig('doctrine_migrations', [
                'migrations' => [Version20261217100000::class],
            ]);
        }

        if ($container->hasExtension('vich_uploader')) {
            $container->prependExtensionConfig('vich_uploader', [
                // Lets namers return a path with subdirectories, which Vich's own storage would flatten (see NestedFileSystemStorage)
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

        // Generated stylesheet directory under public/; a second context with its own database sets its own so flushes do not overwrite, app parameter winning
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
            // Public vote route limiter (see RatingController), roomier than forms since rating one book after another is normal browsing
            'ui_rating' => [
                'policy' => $sliding,
                'limit' => 30,
                'interval' => '10 minutes',
            ],
            // Wishlist route limiter (see FavoriteController), roomier still since saving several items and returning to the list is ordinary browsing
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
            // Public review form limiter (see ReviewController), far tighter: three an hour from one caller is already plenty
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
