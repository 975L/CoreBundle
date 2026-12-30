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

    // A front route like "/management-de-projet" must not be taken for the back office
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
        // Minimum back office role since each block filters itself, see BackOfficeAccessVoter for why not editor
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
            // Favicon shown only once it exists, name escaped since EasyAdmin prints titles raw, quotes left as is
            ->setTitle((is_file($this->projectDir . '/public/favicon.ico') ? '<img src="/favicon.ico">' : '') . htmlspecialchars((string) $this->configService->get('site-name'), \ENT_NOQUOTES))
            ->setFaviconPath('/favicon.ico')
            ->setTranslationDomain('config')
            ->setTheme($this->theme())
        ;

        // EasyAdmin's language selector, hidden below two locales, LocaleListener keeping the "?_locale=xx" choice
        return $this->siteLocales->isMultilingual() ? $dashboard->setLocales($this->siteLocales->all()) : $dashboard;
    }

    // Back office in the site's primary color to tell sites apart, unusable colors falling back to EasyAdmin teal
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

    // Account page plus "View as" lower roles and a way back, read off real roles, not the previewed ones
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

    // Injects bundle form themes into Crud config, since EasyAdmin's "only" ignores app twig.form_themes
    #[\Override]
    public function configureCrud(): Crud
    {
        $crud = Crud::new()
            // Admin's chosen page size via the overridden paginator, EasyAdmin only knowing a fixed size
            ->setPaginatorPageSize($this->paginatorPageSize->resolve())
            // Row actions inline, where IconOnlyRowActionsExtension turns them into icons - a CRUD still free to ask for its dropdown back
            ->showEntityActionsInlined()
            // Default creation order so unordered pagination does not repeat or lose rows, overridable by setDefaultSort()
            ->setDefaultSort(['id' => 'ASC'])
            ->overrideTemplate('crud/paginator', '@c975LUi/management/paginator.html.twig');

        foreach ($this->formThemeRegistry->all() as $formTheme) {
            $crud->addFormTheme($formTheme);
        }

        return $crud;
    }

    // Each bundle's controllers-admin.js, its own Stimulus app, needing an 'entrypoint' => true importmap line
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

        // Guided-project mount on every admin page so it survives reloads, without overriding the layout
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

    // One stylesheet per bundle in dev; in prod the compiled file, versioned by its mtime as it is served "immutable", or the list when not built yet
    private function managementStylesheets(): array
    {
        $compiledPath = $this->buildDir . '/admin.css';
        $compiledMtime = $this->debug ? false : @filemtime($this->projectDir . '/public/' . $compiledPath);
        if (false !== $compiledMtime) {
            return [$compiledPath . '?v=' . $compiledMtime];
        }

        return array_map($this->addCacheBustingParam(...), $this->stylesheetManagementRegistry->all());
    }

    // Back-office CSS keeps a fixed path with a one-year expiry, hiding fixes until reload, absolute URLs left untouched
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
