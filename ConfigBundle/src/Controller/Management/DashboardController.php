<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Controller\Management;

use c975L\ConfigBundle\Controller\RolePreviewController;
use c975L\ConfigBundle\Management\AlertBuilder;
use c975L\ConfigBundle\Management\DashboardWidgetBuilder;
use c975L\ConfigBundle\Management\EssentialActionBuilder;
use c975L\ConfigBundle\Management\GuidedProjectBuilder;
use c975L\ConfigBundle\Management\GuidedProjectMountBuilder;
use c975L\ConfigBundle\Management\MenuBuilder;
use c975L\ConfigBundle\Management\OnboardingStepBuilder;
use c975L\ConfigBundle\Management\PageOverlayBuilder;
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
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Asset;
use EasyCorp\Bundle\EasyAdminBundle\Config\Assets;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Config\Option\Font;
use EasyCorp\Bundle\EasyAdminBundle\Config\Option\GrayScale;
use EasyCorp\Bundle\EasyAdminBundle\Config\Option\ThemeColor;
use EasyCorp\Bundle\EasyAdminBundle\Config\Theme;
use EasyCorp\Bundle\EasyAdminBundle\Config\UserMenu;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use Symfony\Component\Asset\Packages;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

#[AdminDashboard(routePath: DashboardController::ROUTE_PATH, routeName: 'management')]
class DashboardController extends AbstractDashboardController
{
    // Where the whole back office lives - read by everything that has to tell a management request from a front one (see LocaleListener, MaintenanceListener) rather than spelt again in each
    public const string ROUTE_PATH = '/management';

    // The frontier the constant alone does not draw: a front route named "/management-de-projet" starts with it and is no part of the back office, and read as one it would answer in the back office's language and stay served while the site is down
    public static function isManagementPath(string $path): bool
    {
        return self::ROUTE_PATH === $path || str_starts_with($path, self::ROUTE_PATH . '/');
    }

    // 23 services injected, well past what a constructor should ask for: owed a grouping of its own, not silenced for good
    public function __construct(
        private readonly MenuBuilder $menuBuilder,
        private readonly WhatsNewBuilder $whatsNewBuilder,
        private readonly AlertBuilder $alertBuilder,
        private readonly ShortcutBuilder $shortcutBuilder,
        private readonly EssentialActionBuilder $essentialActionBuilder,
        private readonly DashboardWidgetBuilder $dashboardWidgetBuilder,
        private readonly OnboardingStepBuilder $onboardingStepBuilder,
        private readonly GuidedProjectBuilder $guidedProjectBuilder,
        private readonly GuidedProjectMountBuilder $guidedProjectMountBuilder,
        private readonly PageOverlayBuilder $pageOverlayBuilder,
        private readonly UnusedFeatureBuilder $unusedFeatureBuilder,
        private readonly ConfigServiceInterface $configService,
        private readonly CreditsExtension $creditsExtension,
        private readonly ScriptAdminRegistry $scriptAdminRegistry,
        private readonly StylesheetManagementRegistry $stylesheetManagementRegistry,
        private readonly FormThemeRegistry $formThemeRegistry,
        private readonly PaginatorPageSize $paginatorPageSize,
        private readonly TranslatorInterface $translator,
        private readonly Packages $packages,
        #[Autowire(param: 'kernel.debug')]
        private readonly bool $debug,
        #[Autowire(param: 'kernel.project_dir')]
        private readonly string $projectDir,
        #[Autowire(param: 'c975l_ui.build_dir')]
        private readonly string $buildDir,
        private readonly SiteLocales $siteLocales,
        private readonly RolePreview $rolePreview,
        private readonly CsrfTokenManagerInterface $csrfTokenManager,
    ) {
    }

    #[\Override]
    public function index(): Response
    {
        // The floor rather than one named bar: every block below either filters itself by role (menus, links, alerts, shortcuts, guided projects) or is only built for an admin (the essential actions), so what each user gets is the part of the back office that is theirs, not a 403 on the way in. Read BackOfficeAccessVoter for why a plain site-role-editor here would lock out an account holding only the admin one
        $this->denyAccessUnlessGranted(BackOfficeAccessVoter::ACCESS);

        $isAdmin = $this->isGranted($this->configService->get('site-role-admin'));

        // Built once, the tour pointing at the panel only when it shows anything
        $unusedFeatures = $this->unusedFeatureBuilder->getFeatures();

        // Only whether there is any, the list having a page of its own (see GuidedProjectController::index()) the tour walks to like the header's other buttons
        $hasGuidedProjects = [] !== $this->guidedProjectBuilder->getProjects();

        return $this->render(
            '@c975LConfig/management/index.html.twig',
            [
                'menus' => $this->menuBuilder->getMenus(),
                'routes' => $this->menuBuilder->getLinks(),
                'alerts' => $this->alertBuilder->getAlerts(),
                'shortcutCategories' => $this->shortcutBuilder->getCategories(),
                'whatsNew' => $this->whatsNewBuilder->getLatest(),
                // The checklist is the site's own setup, start to finish - an editor has the role for none of the screens it links to, so it is not built for them at all rather than gated action by action
                'essentialActions' => $isAdmin ? $this->essentialActionBuilder->getActions() : [],
                'essentialActionsProgress' => $isAdmin ? $this->essentialActionBuilder->getProgress() : [],
                'widgets' => $this->dashboardWidgetBuilder->getWidgets(),
                // The sidebar first, then the header's links out to the ecosystem, then the unused features panel, the last thing the tour points at
                'onboardingSteps' => [...$this->onboardingStepBuilder->getSteps(), ...$this->onboardingStepBuilder->getHeaderSteps($hasGuidedProjects), ...$this->onboardingStepBuilder->getUnusedFeaturesSteps($unusedFeatures)],
                'hasGuidedProjects' => $hasGuidedProjects,
                'unusedFeatures' => $unusedFeatures,
            ]
        );
    }

    #[\Override]
    public function configureDashboard(): Dashboard
    {
        $dashboard = Dashboard::new()
            // Fixed path: c975L\SiteBundle's SiteGraphicCrudController always saves the favicon there (see UiMediaNamer), shown only once it exists so a site not given one yet shows no broken image. The name escaped, EasyAdmin printing the title raw on every page - quotes left as they are, the logo's tooltip escaping the title a second time
            ->setTitle((is_file($this->projectDir . '/public/favicon.ico') ? '<img src="/favicon.ico">' : '') . htmlspecialchars((string) $this->configService->get('site-name'), \ENT_NOQUOTES))
            ->setFaviconPath('/favicon.ico')
            ->setTranslationDomain('config')
            ->setTheme($this->theme())
        ;

        // EasyAdmin's own language selector, which names each language in its own, and nothing at all below two declared locales - it only appends "?_locale=xx" and reads it back nowhere, so LocaleListener is what keeps the choice
        return $this->siteLocales->isMultilingual() ? $dashboard->setLocales($this->siteLocales->all()) : $dashboard;
    }

    // One look for every site's back office, in the site's own primary colour (its dark-mode one in dark mode) so that each is told apart at a glance - a dark colour EasyAdmin does not take is dropped alone, a light one gives way to EasyAdmin's teal (empty, with an alpha channel, or not in hex, rgb(), hsl() or oklch())
    private function theme(): Theme
    {
        $theme = Theme::new()
            ->grays(GrayScale::SLATE)
            ->radius('lg')
            ->spacing('md')
            ->font(base: Font::AtkinsonHyperlegibleNext)
        ;

        $primary = (string) $this->configService->get('theme-color-primary');
        $dark = (string) $this->configService->get('theme-color-primary-dark-mode');

        return $this->withPrimaryColor($theme, $primary, '' === $dark ? null : $dark)
            ?? $this->withPrimaryColor($theme, $primary, null)
            ?? $theme->primaryColor(ThemeColor::Teal);
    }

    // The theme in these colours, or null when EasyAdmin refuses one of them
    private function withPrimaryColor(Theme $theme, string $color, ?string $dark): ?Theme
    {
        try {
            return $theme->primaryColor($color, $dark);
        } catch (\InvalidArgumentException) {
            return null;
        }
    }

    // The account's own page, where a site with an administrator alone changes its address and password too (see AccountController), then "View as" one entry per level below the account's own, and the way back while one is previewed (see RolePreview) - read off the user's real roles, isGranted() already answering for the previewed level
    #[\Override]
    public function configureUserMenu(UserInterface $user): UserMenu
    {
        $userMenu = parent::configureUserMenu($user)
            ->addMenuItems([MenuItem::linkToUrl($this->translator->trans('label.my_account', [], 'config'), 'fa fa-user', $this->generateUrl('config_account'))]);
        $token = $this->csrfTokenManager->getToken(RolePreviewController::CSRF_ID)->getValue();

        $items = [];
        if (null !== $this->rolePreview->activeLevel($user->getRoles())) {
            $items[] = MenuItem::linkToUrl($this->translator->trans('label.role_preview_stop', [], 'config'), 'fa fa-rotate-left', $this->generateUrl('config_role_preview_stop', ['_token' => $token]));
        }

        foreach (array_keys($this->rolePreview->availableLevels($user->getRoles())) as $level) {
            $label = $this->translator->trans('label.role_preview_as', ['%level%' => $this->translator->trans('label.role_preview_level_' . $level, [], 'config')], 'config');
            $items[] = MenuItem::linkToUrl($label, 'fa fa-eye', $this->generateUrl('config_role_preview_start', ['level' => $level, '_token' => $token]));
        }

        return [] === $items ? $userMenu : $userMenu->addMenuItems([MenuItem::section($this->translator->trans('label.role_preview', [], 'config')), ...$items]);
    }

    // EasyAdmin renders every CRUD form with "{% form_theme form with ea.crud.formThemes only %}" (see vendor/easycorp/.../crud/edit.html.twig) - the "only" keyword means the app-wide twig.form_themes config is never consulted there, so bundle-contributed form themes (Trix editor, icon picker, "used in"...) have to be injected into the Crud config itself instead, here, the single place every CRUD controller's own configureCrud() inherits its default from (see FormThemeProviderInterface for the extension point bundles implement to reach this).
    #[\Override]
    public function configureCrud(): Crud
    {
        $crud = Crud::new()
            // How many rows a list shows, an admin's own choice when they made one (see PaginatorPageSize) - EasyAdmin only knows a fixed size, set here for every CRUD at once, and the overridden paginator is where the sizes are offered
            ->setPaginatorPageSize($this->paginatorPageSize->resolve())
            // Row actions inline, where IconOnlyRowActionsExtension turns them into icons - a CRUD still free to ask for its dropdown back
            ->showEntityActionsInlined()
            // A list with no order of its own pages through rows the database returns in any order, the same row showing on two pages or on none: the order rows were created in, which is the one lists show today, a CRUD's own setDefaultSort() replacing it
            ->setDefaultSort(['id' => 'ASC'])
            ->overrideTemplate('crud/paginator', '@c975LUi/management/paginator.html.twig');

        foreach ($this->formThemeRegistry->all() as $formTheme) {
            $crud->addFormTheme($formTheme);
        }

        return $crud;
    }

    // Each bundle providing EasyAdmin/Stimulus controllers contributes its controllers-admin.js via BundleScriptAdminProviderInterface (c975L/UiBundle) - each one starts its own independent Stimulus app. Each entry also needs a matching 'entrypoint' => true line in the app's importmap.php.
    #[\Override]
    public function configureAssets(): Assets
    {
        $assets = Assets::new()
            ->addJsFile(Asset::fromEasyAdminAssetPackage('field-text-editor.js'))
            ->addCssFile(Asset::fromEasyAdminAssetPackage('field-text-editor.css'));

        foreach ($this->scriptAdminRegistry->all() as $script) {
            $assets->addAssetMapperEntry($script);
        }

        foreach ($this->managementStylesheets() as $stylesheet) {
            $assets->addCssFile($stylesheet);
        }

        // The guided-project panel has to survive the page loads a project walks the user through, so its mount element goes on every admin page, not just the dashboard - EasyAdmin renders this on all of them (see its layout.html.twig), which spares an override of that layout
        $assets->addHtmlContentToBody($this->guidedProjectMountBuilder->getHtml());

        // Same reason for what other bundles draw over every page (e.g. UiBundle's Donovan panel): a menu click reloads the page, and the overlay must come back with it
        foreach ($this->pageOverlayBuilder->getOverlays() as $overlay) {
            $assets->addHtmlContentToBody($this->renderView($overlay['template'], $overlay['context']));
        }

        // The way back from a role preview, on every admin page the same way - the template checks the stored level against the account's roles itself
        if (null !== $this->rolePreview->storedLevel()) {
            $assets->addHtmlContentToBody($this->renderView('@c975LConfig/components/Security/RolePreviewBanner.html.twig', ['fixed' => true]));
        }

        return $assets;
    }

    // In dev, keeps each bundle's stylesheet separate for instant reload on every CSS edit; in prod, links to the single file compiled by StylesheetCacheWarmer (c975L/UiBundle) instead. That file is written outside any asset-manifest build step, so asset() has no way to know a later warmup changed it - and it sits under the build directory (/bundles/build/ by default), which the sites' .htaccess serves "immutable" for a year, so an admin's browser would otherwise keep the stylesheet it first loaded whatever ships afterwards. Its own mtime is appended as a cache-busting query param instead, exactly as UiBundle's StylesheetExtension does for the front-office site.css. Falls back to the per-bundle list when that compiled file doesn't exist yet (the first request after a deploy, before cache:warmup has run) rather than linking a 404 and losing every back-office style at once
    // @return string[]
    private function managementStylesheets(): array
    {
        $compiledPath = $this->buildDir . '/admin.css';
        $compiledMtime = $this->debug ? false : @filemtime($this->projectDir . '/public/' . $compiledPath);
        if (false !== $compiledMtime) {
            return [$compiledPath . '?v=' . $compiledMtime];
        }

        return array_map($this->addCacheBustingParam(...), $this->stylesheetManagementRegistry->all());
    }

    // Same reasoning for the per-bundle files: assets:install copies them into public/ at a path that never changes either, and the sites serve text/css with a one-year expiry, so a back-office CSS fix stays invisible until a hard reload. An absolute URL (a CDN stylesheet) has no local file and is returned untouched
    private function addCacheBustingParam(string $stylesheet): string
    {
        $mtime = @filemtime($this->projectDir . '/public/' . $stylesheet);

        return false === $mtime ? $stylesheet : $stylesheet . '?v=' . $mtime;
    }

    #[\Override]
    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkToDashboard('label.dashboard', 'fa fa-home')->setPermission(BackOfficeAccessVoter::ACCESS);

        // Menu from bundles, grouped by section and sorted alphabetically
        yield from $this->menuBuilder->getMenuItems();

        yield MenuItem::section('label.user');
        yield MenuItem::linkToLogout('label.signout', 'fa fa-exit');

        // "Made by" logo, shown at the very bottom of the sidebar, only when both configs are filled
        $madeByLogo = $this->configService->get('site-made-by-logo');
        $madeByUrl = $this->configService->get('site-made-by-url');
        if ($madeByLogo && $madeByUrl) {
            $madeByLabel = htmlspecialchars($this->translator->trans($this->creditsExtension->getMadeByLabel(), [], 'site'), ENT_QUOTES);
            // Through the asset packages: the label is raw HTML, so a relative path would resolve against /management/
            yield MenuItem::linkToUrl(
                sprintf(
                    '<span>%s</span><img src="%s" alt="" class="config-made-by-logo">',
                    $madeByLabel,
                    htmlspecialchars($this->packages->getUrl($madeByLogo), ENT_QUOTES),
                ),
                null,
                $madeByUrl,
            )->setLinkTarget('_blank')->setCssClass('menu-item-made-by');
        }
    }
}
