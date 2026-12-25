<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Management;

use c975L\ConfigBundle\Controller\Management\ConfigCrudController;
use c975L\ConfigBundle\Controller\Management\InvitationCrudController;
use c975L\ConfigBundle\Controller\Management\RedirectCrudController;
use c975L\ConfigBundle\Controller\Management\UserCrudController;
use c975L\ConfigBundle\Management\MenuProvider;
use c975L\ConfigBundle\Management\MenuProviderInterface;
use c975L\ConfigBundle\Security\Voter\BackOfficeAccessVoter;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use PHPUnit\Framework\TestCase;

class MenuProviderTest extends TestCase
{
    // Config service double, returning the given map of config values by key
    private function createConfigService(array $values = []): ConfigServiceInterface
    {
        $service = $this->createStub(ConfigServiceInterface::class);
        $service->method('get')->willReturnCallback(static fn (string $key) => $values[$key] ?? null);

        return $service;
    }

    // A url that moved is the editor's business, whoever published the page it pointed at - the bar RedirectCrudController sets on its own index
    public function testTheRedirectsEntryNamesTheEditorRoleAndTheOthersTakeTheAdminDefault(): void
    {
        $menus = new MenuProvider($this->createConfigService(['site-role-editor' => 'ROLE_EDITOR']))->getMenus();

        $this->assertSame('ROLE_EDITOR', $menus['redirect']['role']);
        $this->assertArrayNotHasKey('role', $menus['config']);
        $this->assertArrayNotHasKey('role', $menus['user']);
    }

    public function testGetMenuSectionReturnsTheManagementSectionInTheSiteDomain(): void
    {
        $provider = new MenuProvider($this->createConfigService());

        $this->assertInstanceOf(MenuProviderInterface::class, $provider);
        $this->assertSame(['label' => 'label.management', 'translation_domain' => 'site', 'icon' => 'fas fa-sliders'], $provider->getMenuSection());
    }

    public function testGetMenusExposesTheConfigCrudControllerEntry(): void
    {
        $provider = new MenuProvider($this->createConfigService());

        $menus = $provider->getMenus();

        $this->assertSame(ConfigCrudController::class, $menus['config']['controller']);
        $this->assertSame('label.config', $menus['config']['label']);
        $this->assertSame('config', $menus['config']['translation_domain']);
    }

    // Declared here rather than by SiteBundle as it used to be: an app running Config+Ui plus a satellite bundle but no site foundation still has accounts to manage
    public function testGetMenusExposesTheUserCrudControllerEntry(): void
    {
        $menus = new MenuProvider($this->createConfigService())->getMenus();

        $this->assertSame(UserCrudController::class, $menus['user']['controller']);
        $this->assertSame('label.users', $menus['user']['label']);
        $this->assertSame('config', $menus['user']['translation_domain']);
        // Day-to-day screen, so it stays at the top level rather than in MenuBuilder's collapsed "Advanced" submenu
        $this->assertArrayNotHasKey('tier', $menus['user']);
        // Same key as user_crud_index.html.twig's own explanatory text - one text, not a separate onboarding-only string
        $this->assertSame('label.info_user', $menus['user']['description']);
    }

    // The invitations are an administrator's, beside the accounts they open
    public function testGetMenusExposesTheInvitations(): void
    {
        $menus = new MenuProvider($this->createConfigService())->getMenus();

        $this->assertSame(InvitationCrudController::class, $menus['invitation']['controller']);
        $this->assertSame('label.info_invitation', $menus['invitation']['description']);
    }

    // Also declared here rather than by SiteBundle: the rows answer before the router, so they never depended on page management - a shop-only site needs them just as much
    public function testGetMenusExposesTheRedirectCrudControllerEntry(): void
    {
        $menus = new MenuProvider($this->createConfigService())->getMenus();

        $this->assertSame(RedirectCrudController::class, $menus['redirect']['controller']);
        $this->assertSame('label.redirects', $menus['redirect']['label']);
        $this->assertSame('config', $menus['redirect']['translation_domain']);
        // Set up when a url changes, revisited rarely - MenuBuilder's collapsed "Advanced" submenu
        $this->assertSame('advanced', $menus['redirect']['tier']);
        // Same key as redirect_crud_index.html.twig's own explanatory text
        $this->assertSame('label.info_redirect', $menus['redirect']['description']);
    }

    // The very attribute AgentTokenCrudController asks, so that an admin holding no contributor role sees the entry
    public function testTheAgentTokensOpenToTheWholeBackOffice(): void
    {
        $this->assertSame(BackOfficeAccessVoter::ACCESS, new MenuProvider($this->createConfigService())->getMenus()['agent_token']['role']);
    }

    // Theme configs are edited via Config's own "theme" group (its picker screen) since ThemeCrudController was removed - no separate menu entry
    public function testGetMenusDoesNotExposeASeparateThemeEntry(): void
    {
        $provider = new MenuProvider($this->createConfigService());

        $menus = $provider->getMenus();

        $this->assertArrayNotHasKey('theme', $menus);
    }

    public function testGetLinksExposesTheWhatsNewLink(): void
    {
        $provider = new MenuProvider($this->createConfigService());

        $links = $provider->getLinks();

        $this->assertSame('management_whatsnew_index', $links['whatsnew']['name']);
        $this->assertSame('label.whatsnew', $links['whatsnew']['label']);
        $this->assertSame('config', $links['whatsnew']['translation_domain']);
        // The very attribute WhatsNewController denies on: no role_hierarchy is shipped, so an admin carrying no editor role would otherwise open the screen without ever seeing its link
        $this->assertSame(BackOfficeAccessVoter::ACCESS, $links['whatsnew']['role']);
    }

    // Restricted to ROLE_SUPER_ADMIN since it writes arbitrary content straight into the database (see ContentImportController)
    public function testGetLinksExposesTheContentImportLinkRestrictedToSuperAdmin(): void
    {
        $provider = new MenuProvider($this->createConfigService());

        $links = $provider->getLinks();

        $this->assertSame('management_content_import_index', $links['content_import']['name']);
        $this->assertSame('label.content_import', $links['content_import']['label']);
        $this->assertSame('config', $links['content_import']['translation_domain']);
        $this->assertSame('ROLE_SUPER_ADMIN', $links['content_import']['role']);
        $this->assertSame('label.content_import_help', $links['content_import']['description']);
    }

    // The screen the failed messages alert opens, reachable again once that alert is gone, under the same gate as the controller
    public function testGetLinksExposesTheFailedMessagesLinkUnderAdvanced(): void
    {
        $links = new MenuProvider($this->createConfigService(['site-role-admin' => 'ROLE_ADMIN']))->getLinks();

        $this->assertSame('management_config_messenger_failed', $links['messenger_failed']['name']);
        $this->assertSame('advanced', $links['messenger_failed']['tier']);
        $this->assertSame('ROLE_ADMIN', $links['messenger_failed']['role']);
        $this->assertSame('description.messenger_failed', $links['messenger_failed']['description']);
    }

    // The site link uses the site's own "name"/"url" configs (name passed as a translation parameter so the "Site :" prefix stays translated), opens in a new tab, and is pinned to always stay at the very bottom of the links section (see MenuBuilder::sortAlphabetically)
    public function testGetLinksExposesThePinnedSiteLinkUsingItsNameAndUrlConfigs(): void
    {
        $provider = new MenuProvider($this->createConfigService(['site-name' => 'My Site', 'site-url' => 'https://example.test/']));

        $links = $provider->getLinks();

        $this->assertSame('https://example.test/', $links['site']['url']);
        $this->assertSame('label.site_link', $links['site']['label']);
        $this->assertSame(['%name%' => 'My Site'], $links['site']['label_parameters']);
        $this->assertSame('_blank', $links['site']['target']);
        $this->assertTrue($links['site']['pinned']);
        $this->assertSame('description.site_link', $links['site']['description']);
    }

    // No usable label/url to build a link from until the site's url config is actually filled in - onboarding not done yet
    public function testGetLinksOmitsTheSiteLinkWhenSiteUrlIsNotConfigured(): void
    {
        $provider = new MenuProvider($this->createConfigService());

        $links = $provider->getLinks();

        $this->assertArrayNotHasKey('site', $links);
    }
}
