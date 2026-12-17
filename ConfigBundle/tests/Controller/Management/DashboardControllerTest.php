<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Controller\Management;

use c975L\ConfigBundle\Controller\Management\DashboardController;
use c975L\ConfigBundle\Management\AlertBuilder;
use c975L\ConfigBundle\Management\DashboardWidgetBuilder;
use c975L\ConfigBundle\Management\EssentialActionBuilder;
use c975L\ConfigBundle\Management\GuidedProjectBuilder;
use c975L\ConfigBundle\Management\GuidedProjectMountBuilder;
use c975L\ConfigBundle\Management\MenuBuilder;
use c975L\ConfigBundle\Management\OnboardingStepBuilder;
use c975L\ConfigBundle\Management\PageOverlayBuilder;
use c975L\ConfigBundle\Management\PageOverlayProviderInterface;
use c975L\ConfigBundle\Management\ShortcutBuilder;
use c975L\ConfigBundle\Management\UnusedFeatureBuilder;
use c975L\ConfigBundle\Management\WhatsNewBuilder;
use c975L\ConfigBundle\Security\RolePreview;
use c975L\ConfigBundle\Security\Voter\BackOfficeAccessVoter;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ConfigBundle\Service\SiteLocales;
use c975L\ConfigBundle\Twig\CreditsExtension;
use c975L\UiBundle\Management\PaginatorPageSize;
use c975L\UiBundle\Registry\FormThemeRegistry;
use c975L\UiBundle\Registry\ScriptAdminRegistry;
use c975L\UiBundle\Registry\StylesheetManagementRegistry;
use EasyCorp\Bundle\EasyAdminBundle\Config\Option\ThemeColor;
use EasyCorp\Bundle\EasyAdminBundle\Config\Theme;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Asset\Packages;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\User\InMemoryUser;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;

class DashboardControllerTest extends TestCase
{
    use ControllerContainerTestTrait;

    private ?string $projectDir = null;

    protected function tearDown(): void
    {
        if (null !== $this->projectDir) {
            $this->removeDirectory($this->projectDir);
            $this->projectDir = null;
        }
    }

    private function createController(bool $debug, array $managementStylesheets, array $configs = [], string $guidedProjectMount = '', PaginatorPageSize $paginatorPageSize = new PaginatorPageSize(new RequestStack()), ?EssentialActionBuilder $essentialActionBuilder = null, array $enabledLocales = ['fr'], PageOverlayBuilder $pageOverlayBuilder = new PageOverlayBuilder([])): DashboardController
    {
        $guidedProjectMountBuilder = $this->createStub(GuidedProjectMountBuilder::class);
        $guidedProjectMountBuilder->method('getHtml')->willReturn($guidedProjectMount);

        $stylesheetManagementRegistry = $this->createStub(StylesheetManagementRegistry::class);
        $stylesheetManagementRegistry->method('all')->willReturn($managementStylesheets);

        // Both bars are always set: configureMenuItems() passes the editor one straight to setPermission(), which rejects null, and index() reads them both. The contributor one completes the ladder the user menu offers
        $configs += ['site-role-admin' => 'ROLE_ADMIN', 'site-role-editor' => 'ROLE_EDITOR', 'site-role-contributor' => 'ROLE_CONTRIBUTOR'];
        $configService = $this->createStub(ConfigServiceInterface::class);
        $configService->method('get')->willReturnCallback(fn (string $key) => $configs[$key] ?? null);

        // Echoes the key back, so a test can tell which label the menu item was built from
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnCallback(static fn (string $id): string => $id);

        $csrfTokenManager = $this->createStub(CsrfTokenManagerInterface::class);
        $csrfTokenManager->method('getToken')->willReturn(new CsrfToken('role_preview', 'token'));

        // Stands in for the real asset packages, which turn a logical path into its digested public URL
        $packages = $this->createStub(Packages::class);
        $packages->method('getUrl')->willReturnCallback(
            fn (string $path) => str_starts_with($path, 'http') ? $path : '/assets/' . $path . '?digest'
        );

        return new DashboardController(
            $this->createStub(MenuBuilder::class),
            $this->createStub(WhatsNewBuilder::class),
            $this->createStub(AlertBuilder::class),
            $this->createStub(ShortcutBuilder::class),
            $essentialActionBuilder ?? $this->createStub(EssentialActionBuilder::class),
            $this->createStub(DashboardWidgetBuilder::class),
            $this->createStub(OnboardingStepBuilder::class),
            $this->createStub(GuidedProjectBuilder::class),
            $guidedProjectMountBuilder,
            $pageOverlayBuilder,
            $this->createStub(UnusedFeatureBuilder::class),
            $configService,
            new CreditsExtension($configService),
            $this->createStub(ScriptAdminRegistry::class),
            $stylesheetManagementRegistry,
            $this->createStub(FormThemeRegistry::class),
            $paginatorPageSize,
            $translator,
            $packages,
            $debug,
            $this->projectDir ?? sys_get_temp_dir(),
            'bundles/build',
            new SiteLocales($enabledLocales, $enabledLocales[0] ?? 'fr'),
            // No session on the request: no preview is ever on, as for most requests
            new RolePreview($configService, new RequestStack()),
            $csrfTokenManager,
        );
    }

    // The controller stamps each stylesheet with its own mtime, so the files have to actually exist somewhere - a throwaway project dir holding just the ones a test cares about
    private function createProjectDir(array $publicFiles): string
    {
        $this->projectDir = sys_get_temp_dir() . '/c975l-dashboard-' . uniqid('', true);
        foreach ($publicFiles as $path) {
            $fullPath = $this->projectDir . '/public/' . $path;
            @mkdir(\dirname($fullPath), 0777, true);
            file_put_contents($fullPath, '/* css */');
        }

        return $this->projectDir;
    }

    private function removeDirectory(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }

        foreach (scandir($directory) as $entry) {
            if ('.' === $entry || '..' === $entry) {
                continue;
            }
            $path = $directory . '/' . $entry;
            is_dir($path) ? $this->removeDirectory($path) : unlink($path);
        }

        rmdir($directory);
    }

    private function getMadeByLabel(DashboardController $controller): ?string
    {
        foreach ($controller->configureMenuItems() as $item) {
            $label = $item->getAsDto()->getLabel();
            if (is_string($label) && preg_match('/<span>([^<]*)<\/span>/', $label, $match)) {
                return $match[1];
            }
        }

        return null;
    }

    // The labels EasyAdmin's own language selector is given, empty when the dashboard declares none
    private function getLocaleLabels(DashboardController $controller): array
    {
        return array_map(
            static fn ($localeDto) => $localeDto->getName(),
            $controller->configureDashboard()->getAsDto()->getLocales(),
        );
    }

    // The back office takes the site's primary colour, and the common look around it
    public function testTheBackOfficeTakesTheSitePrimaryColour(): void
    {
        $theme = $this->createController(false, [], ['theme-color-primary' => 'rgb(28, 87, 140)'])->configureDashboard()->getAsDto()->getTheme();

        $this->assertSame('rgb(28, 87, 140)', $theme?->getPrimaryColor());
        $this->assertSame('0.375rem', $theme->getRadius());
    }

    // Dark mode takes the site's dark-mode primary colour, the light one when it is empty
    public function testDarkModeTakesTheSiteDarkModePrimaryColour(): void
    {
        $theme = $this->createController(false, [], ['theme-color-primary' => '#0a2d6b', 'theme-color-primary-dark-mode' => '#7fb2ff'])->configureDashboard()->getAsDto()->getTheme();
        $this->assertSame('#7fb2ff', $theme?->getDarkPrimaryColor());

        $theme = $this->createController(false, [], ['theme-color-primary' => '#0a2d6b'])->configureDashboard()->getAsDto()->getTheme();
        $this->assertSame('#0a2d6b', $theme?->getPrimaryColor());
        $this->assertNull($theme->getDarkPrimaryColor());
    }

    // A dark-mode colour EasyAdmin does not take is dropped alone, the site's primary colour staying
    public function testARefusedDarkModeColourIsDroppedAlone(): void
    {
        $theme = $this->createController(false, [], ['theme-color-primary' => '#0a2d6b', 'theme-color-primary-dark-mode' => 'rgba(127, 178, 255, 0.5)'])->configureDashboard()->getAsDto()->getTheme();

        $this->assertSame('#0a2d6b', $theme?->getPrimaryColor());
        $this->assertNull($theme->getDarkPrimaryColor());
    }

    // A colour EasyAdmin does not take, or none at all, gives way to teal rather than breaking the back office
    public function testAColourEasyAdminRefusesGivesWayToTeal(): void
    {
        $teal = Theme::new()->primaryColor(ThemeColor::Teal)->getAsDto()->getPrimaryColor();

        foreach (['rgba(28, 87, 140, 0.5)', null] as $colour) {
            $theme = $this->createController(false, [], ['theme-color-primary' => $colour])->configureDashboard()->getAsDto()->getTheme();
            $this->assertSame($teal, $theme?->getPrimaryColor());
        }
    }

    // The back office's own floor, read by LocaleListener and MaintenanceListener rather than spelt again in each
    public function testTheDashboardPathItselfIsAManagementPath(): void
    {
        $this->assertSame('/management', DashboardController::ROUTE_PATH);
        $this->assertTrue(DashboardController::isManagementPath('/management'));
        $this->assertTrue(DashboardController::isManagementPath('/management/config'));
    }

    // The frontier the constant alone does not draw: a front route starting with the same string is no part of the back office, and would otherwise answer in its language and stay served while the site is down
    public function testAFrontRouteMerelyStartingWithTheSameStringIsNotOne(): void
    {
        $this->assertFalse(DashboardController::isManagementPath('/management-de-projet'));
        $this->assertFalse(DashboardController::isManagementPath('/managementary'));
        $this->assertFalse(DashboardController::isManagementPath('/pages/management'));
        $this->assertFalse(DashboardController::isManagementPath('/'));
    }

    // EasyAdmin prints the title raw on every page, so the site's name is escaped there
    public function testTheSiteNameIsEscapedInTheTitle(): void
    {
        $this->createProjectDir(['favicon.ico']);
        $controller = $this->createController(false, [], ['site-name' => "L'Atelier <script>"]);

        $this->assertSame('<img src="/favicon.ico">L\'Atelier &lt;script&gt;', $controller->configureDashboard()->getAsDto()->getTitle());
    }

    // A site not given its favicon yet shows its name alone, never a broken image
    public function testTheTitleShowsNoImageBeforeTheFaviconExists(): void
    {
        $this->createProjectDir([]);
        $controller = $this->createController(false, [], ['site-name' => 'Catalog']);

        $this->assertSame('Catalog', $controller->configureDashboard()->getAsDto()->getTitle());
    }

    // The no-regression contract: a site that has not declared several languages keeps the back office it always had
    public function testASiteWithOneLocaleShowsNoLanguageMenu(): void
    {
        $controller = $this->createController(false, [], enabledLocales: ['fr']);

        $this->assertSame([], $this->getLocaleLabels($controller));
    }

    // Each language named in its own: that is how a reader finds theirs in a list written in a language they don't read
    public function testEachDeclaredLanguageIsOfferedUnderItsOwnName(): void
    {
        $controller = $this->createController(false, [], enabledLocales: ['fr', 'en']);

        $this->assertSame(['français', 'English'], $this->getLocaleLabels($controller));
    }

    private function getMadeByLogoSrc(DashboardController $controller): ?string
    {
        foreach ($controller->configureMenuItems() as $item) {
            $label = $item->getAsDto()->getLabel();
            if (is_string($label) && preg_match('/<img src="([^"]*)"/', $label, $match)) {
                return $match[1];
            }
        }

        return null;
    }

    // In dev, each bundle-contributed management stylesheet is added separately, for instant reload on every CSS edit
    // The dashboard opens to anyone standing on the back-office floor, its blocks answering for what they may see - and the floor is a voter attribute, not one named bar: no role_hierarchy is shipped, so an account holding only the admin one passes no site-role-editor gate (see BackOfficeAccessVoter)
    public function testIndexOpensToAnyoneOnTheBackOfficeFloor(): void
    {
        $this->assertSame(200, $this->renderIndexFor([BackOfficeAccessVoter::ACCESS])['status']);
    }

    // The checklist walks the site's own setup, screen by screen, and an editor has the role for none of them - it is not built for them rather than gated action by action
    public function testIndexBuildsNoEssentialActionForAnEditor(): void
    {
        $editor = $this->renderIndexFor([BackOfficeAccessVoter::ACCESS]);
        $admin = $this->renderIndexFor([BackOfficeAccessVoter::ACCESS, 'ROLE_ADMIN']);

        $this->assertSame([], $editor['context']['essentialActions']);
        $this->assertSame([], $editor['context']['essentialActionsProgress']);
        $this->assertSame([['slug' => 'site-name']], $admin['context']['essentialActions']);
        $this->assertSame(['done' => 1, 'total' => 3], $admin['context']['essentialActionsProgress']);
    }

    // The owner is offered every level below the top, one "view as" link each under their own section
    public function testTheUserMenuOffersEveryLevelBelowTheOwner(): void
    {
        $this->assertSame(5, $this->userMenuItemCount(['ROLE_SUPER_ADMIN', 'ROLE_ADMIN', 'ROLE_EDITOR']) - $this->userMenuItemCount(['ROLE_USER']));
    }

    // An editor looks through the contributor and the member only
    public function testTheUserMenuOffersAnEditorTheTwoLevelsBelow(): void
    {
        $this->assertSame(3, $this->userMenuItemCount(['ROLE_EDITOR']) - $this->userMenuItemCount(['ROLE_USER']));
    }

    // Every account reaches its own page from the back office, a site with an administrator alone having no navbar link to it
    public function testTheUserMenuLinksTheAccountPage(): void
    {
        $urls = array_map(static fn ($item): ?string => $item->getLinkUrl(), $this->userMenuItems(['ROLE_USER']));

        $this->assertContains('/config_account', $urls);
    }

    // How many entries the user menu holds for an account carrying these roles
    private function userMenuItemCount(array $roles): int
    {
        return \count($this->userMenuItems($roles));
    }

    // The entries of the user menu for an account carrying these roles
    private function userMenuItems(array $roles): array
    {
        $controller = $this->createController(false, []);

        $router = $this->createStub(UrlGeneratorInterface::class);
        $router->method('generate')->willReturnCallback(static fn (string $name): string => '/' . $name);

        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createStub(AuthorizationCheckerInterface::class),
            'router' => $router,
        ]));

        return $controller->configureUserMenu(new InMemoryUser('account', null, $roles))->getAsDto()->getItems();
    }

    // Renders index() for a user granted exactly these attributes, and hands back the status and the variables the template was given
    private function renderIndexFor(array $granted): array
    {
        $essentialActionBuilder = $this->createStub(EssentialActionBuilder::class);
        $essentialActionBuilder->method('getActions')->willReturn([['slug' => 'site-name']]);
        $essentialActionBuilder->method('getProgress')->willReturn(['done' => 1, 'total' => 3]);

        $controller = $this->createController(false, [], essentialActionBuilder: $essentialActionBuilder);

        $checker = $this->createStub(AuthorizationCheckerInterface::class);
        $checker->method('isGranted')->willReturnCallback(
            static fn (mixed $attribute) => \in_array($attribute, $granted, true)
        );

        $context = [];
        $twig = $this->createStub(Environment::class);
        $twig->method('render')->willReturnCallback(
            function (string $template, array $parameters = []) use (&$context): string {
                $context = $parameters;

                return '<html></html>';
            }
        );

        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $checker,
            'twig' => $twig,
        ]));

        return ['status' => $controller->index()->getStatusCode(), 'context' => $context];
    }

    public function testConfigureAssetsAddsEachManagementStylesheetSeparatelyInDebug(): void
    {
        $this->createProjectDir(['bundles/c975lconfig/css/management.min.css']);
        $controller = $this->createController(true, ['bundles/c975lconfig/css/management.min.css']);

        $cssPaths = array_keys($controller->configureAssets()->getAsDto()->getCssAssets());

        $this->assertNotEmpty(preg_grep('#^bundles/c975lconfig/css/management\.min\.css\?v=#', $cssPaths));
        $this->assertEmpty(preg_grep('#^bundles/build/admin\.css#', $cssPaths));
    }

    // Outside debug, links to the single file compiled by StylesheetCacheWarmer (c975L/UiBundle) instead of the per-bundle list
    public function testConfigureAssetsAddsCompiledAdminStylesheetWhenNotDebug(): void
    {
        $projectDir = $this->createProjectDir(['bundles/build/admin.css']);
        $controller = $this->createController(false, ['bundles/c975lconfig/css/management.min.css']);

        $cssPaths = array_keys($controller->configureAssets()->getAsDto()->getCssAssets());

        $this->assertContains('bundles/build/admin.css?v=' . filemtime($projectDir . '/public/bundles/build/admin.css'), $cssPaths);
        $this->assertEmpty(preg_grep('#^bundles/c975lconfig#', $cssPaths));
    }

    // /bundles/build/ is served "immutable" for a year by the sites' .htaccess and the compiled file is written outside any asset-manifest build step - without its mtime on the url, an admin's browser keeps the stylesheet it first loaded whatever ships afterwards
    public function testCompiledAdminStylesheetCarriesItsOwnMtimeAsCacheBuster(): void
    {
        $projectDir = $this->createProjectDir(['bundles/build/admin.css']);
        $compiledPath = $projectDir . '/public/bundles/build/admin.css';
        touch($compiledPath, 1750000000);

        $cssPaths = array_keys($this->createController(false, [])->configureAssets()->getAsDto()->getCssAssets());

        $this->assertContains('bundles/build/admin.css?v=1750000000', $cssPaths);
    }

    // The first request after a deploy, before cache:warmup has written the compiled file - linking it anyway would 404 and lose every back-office style at once
    public function testConfigureAssetsFallsBackToThePerBundleListWhenTheCompiledFileIsMissing(): void
    {
        $this->createProjectDir(['bundles/c975lconfig/css/management.min.css']);
        $controller = $this->createController(false, ['bundles/c975lconfig/css/management.min.css']);

        $cssPaths = array_keys($controller->configureAssets()->getAsDto()->getCssAssets());

        $this->assertNotEmpty(preg_grep('#^bundles/c975lconfig/css/management\.min\.css\?v=#', $cssPaths));
        $this->assertEmpty(preg_grep('#^bundles/build/admin\.css#', $cssPaths));
    }

    // A CDN stylesheet has no local file to stat - returned untouched rather than dropped or stamped with a bogus version
    public function testAnAbsoluteStylesheetUrlIsLeftUntouched(): void
    {
        $this->createProjectDir([]);
        $controller = $this->createController(true, ['https://cdn.example.com/cookieconsent.min.css']);

        $cssPaths = array_keys($controller->configureAssets()->getAsDto()->getCssAssets());

        $this->assertContains('https://cdn.example.com/cookieconsent.min.css', $cssPaths);
    }

    // The guided-project panel has to survive the page loads a project walks the user through, so its mount element goes into the body of every admin page rather than into the dashboard template alone - EasyAdmin renders these on all of them, which spares an override of its layout
    public function testConfigureAssetsMountsTheGuidedProjectPanelOnEveryAdminPage(): void
    {
        $controller = $this->createController(true, [], [], '<div data-controller="guided-project"></div>');

        $this->assertContains('<div data-controller="guided-project"></div>', $controller->configureAssets()->getAsDto()->getBodyContents());
    }

    // What another bundle draws over every page (Donovan's panel) is rendered into the body of each of them, so a menu click does not take it away
    public function testConfigureAssetsRendersEveryPageOverlay(): void
    {
        $provider = $this->createStub(PageOverlayProviderInterface::class);
        $provider->method('getPageOverlays')->willReturn([['template' => '@a/overlay.html.twig', 'context' => ['name' => 'Donovan']]]);

        $controller = $this->createController(true, [], pageOverlayBuilder: new PageOverlayBuilder([$provider]));

        $twig = $this->createStub(Environment::class);
        $twig->method('render')->willReturnCallback(static fn (string $template, array $parameters = []): string => '<div>' . $template . ' ' . $parameters['name'] . '</div>');
        $controller->setContainer($this->createContainer(['twig' => $twig]));

        $this->assertContains('<div>@a/overlay.html.twig Donovan</div>', $controller->configureAssets()->getAsDto()->getBodyContents());
    }

    // The label is raw HTML, so a relative path must go through the asset packages, not /management/
    public function testMadeByLogoPathIsResolvedThroughTheAssetPackages(): void
    {
        $controller = $this->createController(false, [], [
            'site-made-by-logo' => 'images/logo.svg',
            'site-made-by-url' => 'https://example.com',
        ]);

        $this->assertSame('/assets/images/logo.svg?digest', $this->getMadeByLogoSrc($controller));
    }

    // A config still holding the absolute URL used before must keep working
    // The sidebar credit follows the same wording config as the footer one: a site only running the system is "Powered by", not "Made by"
    public function testMadeByMenuItemFollowsTheWordingConfig(): void
    {
        $configs = [
            'site-made-by-logo' => 'images/logo.svg',
            'site-made-by-url' => 'https://example.com',
        ];

        $this->assertSame('label.made_by', $this->getMadeByLabel($this->createController(false, [], $configs)));
        $this->assertSame('label.powered_by', $this->getMadeByLabel($this->createController(false, [], $configs + ['made-by-wording' => 'powered'])));
    }

    public function testMadeByLogoAbsoluteUrlIsLeftUntouched(): void
    {
        $controller = $this->createController(false, [], [
            'site-made-by-logo' => 'https://example.com/images/logo.svg',
            'site-made-by-url' => 'https://example.com',
        ]);

        $this->assertSame('https://example.com/images/logo.svg', $this->getMadeByLogoSrc($controller));
    }

    public function testNoMadeByMenuItemWhenEitherConfigIsEmpty(): void
    {
        $controller = $this->createController(false, [], ['site-made-by-logo' => 'images/logo.svg']);

        $this->assertNull($this->getMadeByLogoSrc($controller));
    }

    // Every CRUD of every c975L bundle inherits its page size from here - EasyAdmin's own default (20) applies as long as no admin picked another one
    public function testConfigureCrudAppliesTheDefaultPageSize(): void
    {
        $crudDto = $this->createController(false, [])->configureCrud()->getAsDto();

        $this->assertSame(PaginatorPageSize::DEFAULT_SIZE, $crudDto->getPaginator()->getPageSize());
    }

    // The size an admin clicked in the paginator, read from the url by PaginatorPageSize
    public function testConfigureCrudAppliesThePageSizeAskedForInTheRequest(): void
    {
        $requestStack = new RequestStack([new Request(['pageSize' => '100'])]);

        $crudDto = $this->createController(false, [], [], '', new PaginatorPageSize($requestStack))->configureCrud()->getAsDto();

        $this->assertSame(100, $crudDto->getPaginator()->getPageSize());
    }

    // Every list pages through a stable order, the one its rows were created in, unless its CRUD sorts otherwise
    public function testConfigureCrudSortsEveryListByIdByDefault(): void
    {
        $crudDto = $this->createController(false, [])->configureCrud()->getAsDto();

        $this->assertSame(['id' => 'ASC'], $crudDto->getDefaultSort());
    }

    // The sizes are offered by the overridden paginator, which is what makes the choice reachable at all - and it has to reach every CRUD, hence its place here rather than in each controller
    public function testConfigureCrudOverridesThePaginatorForEveryCrud(): void
    {
        $crudDto = $this->createController(false, [])->configureCrud()->getAsDto();

        $this->assertSame('@c975LUi/management/paginator.html.twig', $crudDto->getOverriddenTemplates()['crud/paginator'] ?? null);
    }

    // Inline, the row actions are where IconOnlyRowActionsExtension turns them into icons - for every CRUD at once
    public function testConfigureCrudShowsTheRowActionsInline(): void
    {
        $crudDto = $this->createController(false, [])->configureCrud()->getAsDto();

        $this->assertFalse($crudDto->showEntityActionsAsDropdown());
    }
}
