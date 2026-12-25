<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Management;

use c975L\ConfigBundle\Controller\Management\ActivityLogCrudController;
use c975L\ConfigBundle\Controller\Management\AgentTokenCrudController;
use c975L\ConfigBundle\Controller\Management\ConfigCrudController;
use c975L\ConfigBundle\Controller\Management\ConfigPruneController;
use c975L\ConfigBundle\Controller\Management\ContentImportController;
use c975L\ConfigBundle\Controller\Management\InvitationCrudController;
use c975L\ConfigBundle\Controller\Management\MessengerFailedController;
use c975L\ConfigBundle\Controller\Management\NotFoundCrudController;
use c975L\ConfigBundle\Controller\Management\RedirectCrudController;
use c975L\ConfigBundle\Controller\Management\UrlMetadataCrudController;
use c975L\ConfigBundle\Controller\Management\UserCrudController;
use c975L\ConfigBundle\Security\Voter\BackOfficeAccessVoter;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ConfigBundle\Service\SiteLocales;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGeneratorInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

// This bundle's own guided projects, running the 1000 block GuidedProjectProviderInterface reserves them - the same docblock stating every other bundle's, so a range is read there rather than recopied here. Each carries the role its own screen is gated by, so a parcours is never offered to someone its very first step turns away - the projects' page the list is started from opens to a contributor (same BackOfficeAccessVoter floor as the dashboard, see GuidedProjectController::index()), and ten of these nineteen walk a screen only an admin may read, two the buttons or tiles only a super admin is shown, and two a screen a super admin alone opens. Only the opening step of each carries an url: from there the parcours walks the screen the user has been sent to, highlighting the button or the field they are meant to use next - one they click themselves, which brings the panel back on that very step (see assets/js/guided-project.js resume())
class ConfigGuidedProjectProvider extends AbstractGuidedProjectProvider
{
    public function __construct(
        private readonly AdminUrlGeneratorInterface $adminUrlGenerator,
        private readonly ConfigServiceInterface $configService,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly SiteLocales $siteLocales,
    ) {
    }

    public function getGuidedProjects(): array
    {
        return [
            $this->settingsProject(),
            $this->healthCheckProject(),
            $this->maintenanceProject(),
            $this->loginCodeProject(),
            $this->registrationProject(),
            $this->notFoundProject(),
            $this->redirectProject(),
            $this->urlMetadataProject(),
            $this->seoProject(),
            $this->userRoleProject(),
            $this->userApproveProject(),
            $this->invitationProject(),
            $this->userAnonymizeProject(),
            $this->rolePreviewProject(),
            $this->agentTokenProject(),
            $this->messengerFailedProject(),
            $this->contentExportProject(),
            $this->contentImportProject(),
            $this->activityLogProject(),
            $this->pruneProject(),
        ];
    }

    // Each role is held on its own, no role_hierarchy being shipped - the one screen where an administrator decides what someone else may do in the back office
    private function userRoleProject(): array
    {
        // The bar UserCrudController sets on its own index and edit
        return self::project('config_user_role', 1060, $this->configService->get('site-role-admin'), [
            ['key' => 'open', 'url' => $this->indexUrl(UserCrudController::class)],
            ['key' => 'edit', 'description' => null, 'highlight' => '.action-edit'],
            // A multiple ChoiceField named "roles", added by hand since EasyAdmin never auto-discovers a json column (see UserCrudController::configureFields())
            ['key' => 'roles', 'highlight' => '[data-guided-user-roles]'],
            ['key' => 'save', 'description' => null, 'highlight' => '.action-saveAndReturn'],
            ['key' => 'done'],
        ]);
    }

    // A registration waiting on a private site, let in from its row when the administrator's email is lost or its button expired
    private function userApproveProject(): array
    {
        // The bar UserCrudController sets on the approve action
        return self::project('config_user_approve', 1062, $this->configService->get('site-role-admin'), [
            ['key' => 'open', 'url' => $this->indexUrl(UserCrudController::class)],
            // Drawn on an account still waiting alone (see UserCrudController::awaitsApproval()), so a site not approving its registrations shows it on no row
            ['key' => 'button', 'highlight' => '.action-approve'],
            ['key' => 'done'],
        ]);
    }

    // Someone let in by email, their account opened by the link they receive rather than by the sign-up form
    private function invitationProject(): array
    {
        // The bar InvitationCrudController sets on its screen
        return self::project('config_invitation', 1063, $this->configService->get('site-role-admin'), [
            ['key' => 'open', 'url' => $this->indexUrl(InvitationCrudController::class)],
            ['key' => 'new', 'highlight' => '.action-new'],
            ['key' => 'email', 'highlight' => '#Invitation_email'],
            ['key' => 'done'],
        ]);
    }

    // The erasure an account holder asks for by e-mail, or an address that bounces: the account stays, what it owns with it, only its identity goes
    private function userAnonymizeProject(): array
    {
        // The bar UserCrudController sets on the anonymize action
        return self::project('config_user_anonymize', 1065, $this->configService->get('site-role-admin'), [
            ['key' => 'open', 'url' => $this->indexUrl(UserCrudController::class)],
            // Drawn on an account the site can anonymize alone (see UserCrudController::isAnonymizable()), so a site holding only its owner and the admin reading this shows it on no row
            ['key' => 'button', 'highlight' => '.action-anonymize'],
            ['key' => 'done'],
        ]);
    }

    // "View as" lives in the user menu, outside the sidebar the onboarding tour walks, so nothing else ever shows it
    private function rolePreviewProject(): array
    {
        // No role: every account standing in the back office has at least the member level below its own to look through (see RolePreview::availableLevels())
        return self::project('config_role_preview', 1070, null, [
            ['key' => 'open', 'url' => $this->urlGenerator->generate('management')],
            // EasyAdmin's own user menu button, where DashboardController::configureUserMenu() adds "My account" then one "View as" entry per level below the account's - the desktop header's, the responsive header drawing a hidden one first
            ['key' => 'menu', 'highlight' => '.navbar-custom-menu .user-details'],
            ['key' => 'banner', 'highlight' => '.role-preview-banner'],
            ['key' => 'done'],
        ]);
    }

    // An agent token is the one thing an AI agent needs to act on the site, and it shows once: the parcours ends on copying it
    private function agentTokenProject(): array
    {
        // The bar AgentTokenCrudController sets on its index and its "new"
        return self::project('config_agent_token', 1075, BackOfficeAccessVoter::ACCESS, [
            ['key' => 'open', 'url' => $this->indexUrl(AgentTokenCrudController::class)],
            ['key' => 'new', 'highlight' => '.action-new'],
            ['key' => 'name', 'highlight' => '#AgentToken_name'],
            ['key' => 'writable', 'highlight' => '#AgentToken_writable'],
            ['key' => 'bundles', 'highlight' => '[data-guided-agent-token-bundles]'],
            ['key' => 'expiration', 'highlight' => '#AgentToken_expiration'],
            ['key' => 'save', 'description' => null, 'highlight' => '.action-saveAndReturn'],
            // The secret lives in the flash alone, only its sha256 being kept (see AgentTokenCrudController::persistEntity())
            ['key' => 'done'],
        ]);
    }

    // A link that leads nowhere is reported by nobody and answered by nothing until someone turns it into a redirect - the one screen where the two ends of that job meet
    private function notFoundProject(): array
    {
        // Slipped between the maintenance rehearsal and the url metadata, next to the redirects this walks to rather than appended after the last of them. The bar NotFoundCrudController sets on its own index and on its "createRedirect", and the one RedirectCrudController sets on the "new" this ends up on
        return self::project('config_not_found', 1040, $this->configService->get('site-role-editor'), [
            ['key' => 'open', 'url' => $this->indexUrl(NotFoundCrudController::class)],
            // Sorted by "lastSeen" descending (see NotFoundCrudController::configureCrud()), so the first row EasyAdmin marks with its entity id is the link that broke most recently
            ['key' => 'row', 'highlight' => 'tr[data-id]'],
            // The site's own broken links against the stale ones other sites publish, which are not fixed the same way (see NotFoundCrudController::configureFilters())
            ['key' => 'internal', 'highlight' => 'tr[data-id] td[data-column="internal"]'],
            // A custom action, so EasyAdmin names its button after it just the same - it opens RedirectCrudController's "new" with the dead path already set (see its createEntity())
            ['key' => 'create', 'highlight' => '.action-createRedirect'],
            ['key' => 'from', 'highlight' => '#Redirect_fromPath'],
            ['key' => 'to', 'highlight' => '#Redirect_toUrl'],
            ['key' => 'save', 'description' => null, 'highlight' => '.action-saveAndReturn'],
            ['key' => 'done'],
        ]);
    }

    // Who did what and when, read rather than written: nothing on this screen changes anything, so the walk stops at finding a row
    private function activityLogProject(): array
    {
        // After the imports, whose rows are among what this screen shows, and before the pruning that closes the list. The bar ActivityLogCrudController sets on its own index
        return self::project('config_activity_log', 1095, $this->configService->get('site-role-admin'), [
            ['key' => 'open', 'url' => $this->indexUrl(ActivityLogCrudController::class)],
            // Sorted by "occurredAt" descending (see ActivityLogCrudController::configureCrud()), so the first row is the latest thing done
            ['key' => 'row', 'highlight' => 'tr[data-id]'],
            ['key' => 'changes', 'highlight' => 'tr[data-id] td[data-column="changes"]'],
            // EasyAdmin's filters button, which names no action of its own (see UiGuidedProjectProvider)
            ['key' => 'filter', 'highlight' => '[data-bs-target="#modal-filters"]'],
            ['key' => 'done'],
        ]);
    }

    // A redirect written by hand rather than from a dead link, the one place a whole folder is moved at once with a trailing "*"
    private function redirectProject(): array
    {
        // Right after the dead links, the same screen reached from its own index rather than from a row of theirs. The bar RedirectCrudController sets on its index and its "new"
        return self::project('config_redirect', 1045, $this->configService->get('site-role-editor'), [
            ['key' => 'open', 'url' => $this->indexUrl(RedirectCrudController::class)],
            ['key' => 'new', 'description' => null, 'highlight' => '.action-new'],
            // Only a row ending on "*" covers what sits below it, the others naming one url alone (see RedirectSubscriber::resolve())
            ['key' => 'from', 'highlight' => '#Redirect_fromPath'],
            ['key' => 'to', 'highlight' => '#Redirect_toUrl'],
            ['key' => 'permanent', 'highlight' => '#Redirect_permanent'],
            // A row ticked "gone" answers 410 and needs no destination (see RedirectSubscriber)
            ['key' => 'gone', 'highlight' => '#Redirect_gone'],
            ['key' => 'save', 'description' => null, 'highlight' => '.action-saveAndReturn'],
            ['key' => 'done'],
        ]);
    }

    // The screen the failed messages alert opens, also linked under "Avancé": what to replay, what to drop
    private function messengerFailedProject(): array
    {
        // An admin opens the screen but is only told the failure is already signaled, the buttons this walks being a super admin's (see MessengerFailedController)
        return self::project('config_messenger_failed', 1080, 'ROLE_SUPER_ADMIN', [
            ['key' => 'open', 'url' => $this->urlGenerator->generate('management_config_messenger_failed')],
            // One error repeated across many messages is one cause, dropped at once from the table above the detail - walked first, the cause shared by many before the message standing alone
            ['key' => 'group', 'highlight' => '[data-messenger-delete-group]'],
            ['key' => 'retry', 'highlight' => '[data-messenger-retry]'],
            ['key' => 'delete', 'highlight' => '[data-messenger-delete]'],
            // Runs the nightly cleanup at once, dropping the minor failures past their retention
            ['key' => 'purge', 'highlight' => 'form[action$="/messenger-failed/purge"] button'],
        ]);
    }

    // Where every setting of every bundle lives, which is the first thing to find on a back office one doesn't know
    private function settingsProject(): array
    {
        $steps = [
            ['key' => 'open', 'url' => $this->indexUrl(ConfigCrudController::class)],
            // The group links carry a marker of their own: the screen holds one tbody per band, whose first row is a heading with no link at all, and the "empty entries" row above them is a state rather than a group (see config_crud_groups.html.twig)
            ['key' => 'group', 'highlight' => '[data-config-group-link]'],
            ['key' => 'entry', 'highlight' => '.action-edit'],
            ['key' => 'value', 'highlight' => '[data-guided-config-value]'],
        ];

        $steps[] = ['key' => 'save', 'description' => null, 'highlight' => '.action-saveAndReturn'];

        // Back on the list, the "translate" button is drawn on a site declaring several languages alone, and only on a row a language can change (see ConfigCrudController::configureActions()) - so it points at a setting the language tabs exist for, where the edit button may have opened any
        if ($this->siteLocales->isMultilingual()) {
            $steps[] = ['key' => 'translate', 'highlight' => '.action-translate'];
        }

        $steps[] = ['key' => 'alerts'];
        // Closes on the one thing this screen never shows: an entry of the "system" group whose effect lands on the visitor rather than on the administrator reading it. No url and no highlight - it names no entry in particular, the project teaching how to reach any of the eighty rather than what each one does
        $steps[] = ['key' => 'visitor'];

        // The bar ConfigCrudController sets on its own index and edit
        return self::project('config_settings', 1010, $this->configService->get('site-role-admin'), $steps);
    }

    // What the site answers to a visitor, checked from the outside rather than taken on trust
    private function healthCheckProject(): array
    {
        // The bar every action of HealthCheckController sets on itself
        return self::project('config_health_check', 1020, $this->configService->get('site-role-admin'), [
            ['key' => 'open', 'url' => $this->urlGenerator->generate('management_health_check_index')],
            ['key' => 'run', 'highlight' => 'form[action$="/health-check/run"] button'],
            ['key' => 'read', 'highlight' => '[data-controller="health-check-table"]'],
            // The pencil a row and each piece of advice carry, opening the very screen - or field - to fix (see health_check/_table.html.twig)
            ['key' => 'edit', 'highlight' => '.health-check-edit-link'],
            // Drawn on a warning or an error row alone, the ones there is something to declare dealt with
            ['key' => 'fix', 'highlight' => '[data-health-check-acknowledge]'],
            ['key' => 'again'],
            ['key' => 'mail'],
        ]);
    }

    // Rehearsed on a quiet day rather than discovered on the day it's needed
    private function maintenanceProject(): array
    {
        // The bar the maintenance toggle shortcut declares, and the settings screen it links back to
        return self::project('config_maintenance', 1030, $this->configService->get('site-role-admin'), [
            ['key' => 'open', 'url' => $this->urlGenerator->generate('management')],
            ['key' => 'enable', 'highlight' => 'form[action$="/config/maintenance-toggle"] button'],
            ['key' => 'check'],
            ['key' => 'disable', 'highlight' => 'form[action$="/config/maintenance-toggle"] button'],
            ['key' => 'done'],
        ]);
    }

    // A safeguard switched from a tile, which nothing else explains: what the code asks of an admin, and for how long a device is spared it
    private function loginCodeProject(): array
    {
        // The bar the login code toggle shortcut declares
        return self::project('config_login_code', 1035, $this->configService->get('site-role-admin'), [
            ['key' => 'open', 'url' => $this->urlGenerator->generate('management')],
            ['key' => 'enable', 'highlight' => 'form[action$="/config/login-code-toggle"] button'],
            ['key' => 'done'],
        ]);
    }

    // The one toggle whose "off" is the state to watch: a site letting nobody register looks exactly like one that works
    private function registrationProject(): array
    {
        // Beside the two other dashboard toggles, before the dead links. The bar the registration toggle shortcut declares
        return self::project('config_registration', 1038, $this->configService->get('site-role-admin'), [
            ['key' => 'open', 'url' => $this->urlGenerator->generate('management')],
            ['key' => 'toggle', 'highlight' => 'form[action$="/config/user-registration-enabled-toggle"] button'],
            // No highlight: the approval is an entry of the Settings screen, which this dashboard does not show
            ['key' => 'approval'],
            ['key' => 'done'],
        ]);
    }

    // The listings no entity carries speak for themselves nowhere else: left empty, a search result or a shared link shows the url and nothing more
    private function urlMetadataProject(): array
    {
        // The bar UrlMetadataCrudController sets on its own index and edit, this one being the editor's
        return self::project('config_url_metadata', 1050, $this->configService->get('site-role-editor'), [
            ['key' => 'open', 'url' => $this->indexUrl(UrlMetadataCrudController::class)],
            // Edit and not new: the rows are created by the c975l:url-metadata:sync command from what the bundles declare, Action::NEW being disabled on purpose (see UrlMetadataCrudController::configureActions())
            ['key' => 'edit', 'highlight' => '.action-edit'],
            ['key' => 'title', 'highlight' => '#UrlMetadata_title'],
            ['key' => 'summary', 'highlight' => '#UrlMetadata_summarySocialNetwork'],
            ['key' => 'image', 'highlight' => '#UrlMetadata_ogImage'],
            ['key' => 'save', 'description' => null, 'highlight' => '.action-saveAndReturn'],
            ['key' => 'done'],
        ]);
    }

    // What search engines and AI crawlers read of the site, rewritten from three tiles rather than waiting for the night
    private function seoProject(): array
    {
        // Right after the url metadata, the other half of what a search engine reads. The bar the three tiles it walks declare
        return self::project('config_seo', 1055, 'ROLE_SUPER_ADMIN', [
            ['key' => 'open', 'url' => $this->urlGenerator->generate('management')],
            ['key' => 'sitemaps', 'highlight' => 'form[action$="/config/sitemaps-create"] button'],
            // Scheduled nightly like the sitemaps and the files, the tile merging in a crawler that just appeared without waiting
            ['key' => 'crawlers', 'highlight' => 'form[action$="/config/seo-crawlers-update"] button'],
            // Last, so robots.txt carries the crawlers the step above just added
            ['key' => 'files', 'highlight' => 'form[action$="/config/seo-files-create"] button'],
        ]);
    }

    // The upstream half of config-content-import: the whole site in one zip, which no screen opens but a dashboard tile
    private function contentExportProject(): array
    {
        // Right before the import it feeds, no renumbering needed. The bar the "export sync all" shortcut declares, and ConfigShortcutController::exportSyncAll() checks
        return self::project('config_content_export', 1085, $this->configService->get('site-role-admin'), [
            ['key' => 'open', 'url' => $this->urlGenerator->generate('management')],
            ['key' => 'download', 'highlight' => 'form[action$="/config/export-sync-all-shortcut"] button'],
            ['key' => 'carry'],
        ]);
    }

    // The other end of a list's "export selection" action, written straight into this environment's database, production included
    private function contentImportProject(): array
    {
        // The screen and its menu link open to a super admin alone (see ContentImportController)
        return self::project('config_content_import', 1090, 'ROLE_SUPER_ADMIN', [
            ['key' => 'open', 'url' => $this->urlGenerator->generate(ContentImportController::IMPORT_ROUTE)],
            ['key' => 'file', 'highlight' => '[data-content-import-file]'],
            ['key' => 'submit', 'highlight' => '[data-content-import-submit]'],
            ['key' => 'check'],
        ]);
    }

    // The entries no configs*.json declares anymore, listed before anything is deleted - the dashboard counterpart of c975l:config:prune
    private function pruneProject(): array
    {
        // The dashboard tile and the screen open to a super admin alone (see ConfigPruneController)
        return self::project('config_prune', 1100, 'ROLE_SUPER_ADMIN', [
            ['key' => 'open', 'url' => $this->urlGenerator->generate(ConfigPruneController::INDEX_ROUTE)],
            // Drawn only when there is something obsolete, every row already ticked
            ['key' => 'review', 'highlight' => '[data-config-prune-table]'],
            ['key' => 'delete', 'highlight' => '[data-config-prune-delete]'],
        ]);
    }

    private function indexUrl(string $controllerFqcn): string
    {
        return $this->adminUrlGenerator
            ->unsetAll()
            ->setController($controllerFqcn)
            ->setAction(Action::INDEX)
            ->generateUrl();
    }
}
