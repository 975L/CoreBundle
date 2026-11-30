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
use c975L\ConfigBundle\Controller\Management\MessengerFailedController;
use c975L\ConfigBundle\Controller\Management\NotFoundCrudController;
use c975L\ConfigBundle\Controller\Management\RedirectCrudController;
use c975L\ConfigBundle\Controller\Management\UrlMetadataCrudController;
use c975L\ConfigBundle\Controller\Management\UserCrudController;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ConfigBundle\Service\SiteLocales;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGeneratorInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

// This bundle's own guided projects, running the 1000 block GuidedProjectProviderInterface reserves them - the same docblock stating every other bundle's, so a range is read there rather than recopied here. Each carries the role its own screen is gated by, so a parcours is never offered to someone its very first step turns away - the projects' page the list is started from opens to a contributor (same BackOfficeAccessVoter floor as the dashboard, see GuidedProjectController::index()), and ten of these nineteen walk a screen only an admin may read, two the buttons or tiles only a super admin is shown, and two a screen a super admin alone opens. Only the opening step of each carries an url: from there the parcours walks the screen the user has been sent to, highlighting the button or the field they are meant to use next - one they click themselves, which brings the panel back on that very step (see assets/js/guided-project.js resume())
class ConfigGuidedProjectProvider implements GuidedProjectProviderInterface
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
        return [
            'slug' => 'config-user-role',
            'label' => 'label.guided_project_config_user_role',
            'description' => 'description.guided_project_config_user_role',
            'translation_domain' => 'config',
            'order' => 1060,
            // The bar UserCrudController sets on its own index and edit
            'role' => $this->configService->get('site-role-admin'),
            'steps' => [
                [
                    'label' => 'label.guided_step_config_user_role_open',
                    'description' => 'description.guided_step_config_user_role_open',
                    'narration' => 'narration.guided_step_config_user_role_open',
                    'url' => $this->indexUrl(UserCrudController::class),
                ],
                [
                    'label' => 'label.guided_step_config_user_role_edit',
                    'narration' => 'narration.guided_step_config_user_role_edit',
                    'highlight' => '.action-edit',
                ],
                [
                    // A multiple ChoiceField named "roles", added by hand since EasyAdmin never auto-discovers a json column (see UserCrudController::configureFields())
                    'label' => 'label.guided_step_config_user_role_roles',
                    'description' => 'description.guided_step_config_user_role_roles',
                    'narration' => 'narration.guided_step_config_user_role_roles',
                    'highlight' => '[data-guided-user-roles]',
                ],
                [
                    'label' => 'label.guided_step_config_user_role_save',
                    'narration' => 'narration.guided_step_config_user_role_save',
                    'highlight' => '.action-saveAndReturn',
                ],
                [
                    'label' => 'label.guided_step_config_user_role_done',
                    'description' => 'description.guided_step_config_user_role_done',
                    'narration' => 'narration.guided_step_config_user_role_done',
                ],
            ],
        ];
    }

    // A registration waiting on a private site, let in from its row when the administrator's email is lost or its button expired
    private function userApproveProject(): array
    {
        return [
            'slug' => 'config-user-approve',
            'label' => 'label.guided_project_config_user_approve',
            'description' => 'description.guided_project_config_user_approve',
            'translation_domain' => 'config',
            'order' => 1062,
            // The bar UserCrudController sets on the approve action
            'role' => $this->configService->get('site-role-admin'),
            'steps' => [
                [
                    'label' => 'label.guided_step_config_user_approve_open',
                    'description' => 'description.guided_step_config_user_approve_open',
                    'narration' => 'narration.guided_step_config_user_approve_open',
                    'url' => $this->indexUrl(UserCrudController::class),
                ],
                [
                    'label' => 'label.guided_step_config_user_approve_button',
                    // Drawn on an account still waiting alone (see UserCrudController::awaitsApproval()), so a site not approving its registrations shows it on no row
                    'description' => 'description.guided_step_config_user_approve_button',
                    'narration' => 'narration.guided_step_config_user_approve_button',
                    'highlight' => '.action-approve',
                ],
                [
                    'label' => 'label.guided_step_config_user_approve_done',
                    'description' => 'description.guided_step_config_user_approve_done',
                    'narration' => 'narration.guided_step_config_user_approve_done',
                ],
            ],
        ];
    }

    // The erasure an account holder asks for by e-mail, or an address that bounces: the account stays, what it owns with it, only its identity goes
    private function userAnonymizeProject(): array
    {
        return [
            'slug' => 'config-user-anonymize',
            'label' => 'label.guided_project_config_user_anonymize',
            'description' => 'description.guided_project_config_user_anonymize',
            'translation_domain' => 'config',
            'order' => 1065,
            // The bar UserCrudController sets on the anonymize action
            'role' => $this->configService->get('site-role-admin'),
            'steps' => [
                [
                    'label' => 'label.guided_step_config_user_anonymize_open',
                    'description' => 'description.guided_step_config_user_anonymize_open',
                    'narration' => 'narration.guided_step_config_user_anonymize_open',
                    'url' => $this->indexUrl(UserCrudController::class),
                ],
                [
                    'label' => 'label.guided_step_config_user_anonymize_button',
                    // Drawn on an account the site can anonymize alone (see UserCrudController::isAnonymizable()), so a site holding only its owner and the admin reading this shows it on no row
                    'description' => 'description.guided_step_config_user_anonymize_button',
                    'narration' => 'narration.guided_step_config_user_anonymize_button',
                    'highlight' => '.action-anonymize',
                ],
                [
                    'label' => 'label.guided_step_config_user_anonymize_done',
                    'description' => 'description.guided_step_config_user_anonymize_done',
                    'narration' => 'narration.guided_step_config_user_anonymize_done',
                ],
            ],
        ];
    }

    // "View as" lives in the user menu, outside the sidebar the onboarding tour walks, so nothing else ever shows it
    private function rolePreviewProject(): array
    {
        return [
            'slug' => 'config-role-preview',
            'label' => 'label.guided_project_config_role_preview',
            'description' => 'description.guided_project_config_role_preview',
            'translation_domain' => 'config',
            'order' => 1070,
            // No role: every account standing in the back office has at least the member level below its own to look through (see RolePreview::availableLevels())
            'steps' => [
                [
                    'label' => 'label.guided_step_config_role_preview_open',
                    'description' => 'description.guided_step_config_role_preview_open',
                    'narration' => 'narration.guided_step_config_role_preview_open',
                    'url' => $this->urlGenerator->generate('management'),
                ],
                [
                    // EasyAdmin's own user menu button, where DashboardController::configureUserMenu() adds "My account" then one "View as" entry per level below the account's - the desktop header's, the responsive header drawing a hidden one first
                    'label' => 'label.guided_step_config_role_preview_menu',
                    'description' => 'description.guided_step_config_role_preview_menu',
                    'narration' => 'narration.guided_step_config_role_preview_menu',
                    'highlight' => '.navbar-custom-menu .user-details',
                ],
                [
                    'label' => 'label.guided_step_config_role_preview_banner',
                    'description' => 'description.guided_step_config_role_preview_banner',
                    'narration' => 'narration.guided_step_config_role_preview_banner',
                    'highlight' => '.role-preview-banner',
                ],
                [
                    'label' => 'label.guided_step_config_role_preview_done',
                    'description' => 'description.guided_step_config_role_preview_done',
                    'narration' => 'narration.guided_step_config_role_preview_done',
                ],
            ],
        ];
    }

    // An agent token is the one thing an AI agent needs to act on the site, and it shows once: the parcours ends on copying it
    private function agentTokenProject(): array
    {
        return [
            'slug' => 'config-agent-token',
            'label' => 'label.guided_project_config_agent_token',
            'description' => 'description.guided_project_config_agent_token',
            'translation_domain' => 'config',
            'order' => 1075,
            // The bar AgentTokenCrudController sets on its index and its "new"
            'role' => $this->configService->get('site-role-contributor'),
            'steps' => [
                [
                    'label' => 'label.guided_step_config_agent_token_open',
                    'description' => 'description.guided_step_config_agent_token_open',
                    'narration' => 'narration.guided_step_config_agent_token_open',
                    'url' => $this->indexUrl(AgentTokenCrudController::class),
                ],
                [
                    'label' => 'label.guided_step_config_agent_token_new',
                    'description' => 'description.guided_step_config_agent_token_new',
                    'narration' => 'narration.guided_step_config_agent_token_new',
                    'highlight' => '.action-new',
                ],
                [
                    'label' => 'label.guided_step_config_agent_token_name',
                    'description' => 'description.guided_step_config_agent_token_name',
                    'narration' => 'narration.guided_step_config_agent_token_name',
                    'highlight' => '#AgentToken_name',
                ],
                [
                    'label' => 'label.guided_step_config_agent_token_writable',
                    'description' => 'description.guided_step_config_agent_token_writable',
                    'narration' => 'narration.guided_step_config_agent_token_writable',
                    'highlight' => '#AgentToken_writable',
                ],
                [
                    'label' => 'label.guided_step_config_agent_token_bundles',
                    'description' => 'description.guided_step_config_agent_token_bundles',
                    'narration' => 'narration.guided_step_config_agent_token_bundles',
                    'highlight' => '[data-guided-agent-token-bundles]',
                ],
                [
                    'label' => 'label.guided_step_config_agent_token_expiration',
                    'description' => 'description.guided_step_config_agent_token_expiration',
                    'narration' => 'narration.guided_step_config_agent_token_expiration',
                    'highlight' => '#AgentToken_expiration',
                ],
                [
                    'label' => 'label.guided_step_config_agent_token_save',
                    'narration' => 'narration.guided_step_config_agent_token_save',
                    'highlight' => '.action-saveAndReturn',
                ],
                [
                    // The secret lives in the flash alone, only its sha256 being kept (see AgentTokenCrudController::persistEntity())
                    'label' => 'label.guided_step_config_agent_token_done',
                    'description' => 'description.guided_step_config_agent_token_done',
                    'narration' => 'narration.guided_step_config_agent_token_done',
                ],
            ],
        ];
    }

    // A link that leads nowhere is reported by nobody and answered by nothing until someone turns it into a redirect - the one screen where the two ends of that job meet
    private function notFoundProject(): array
    {
        return [
            'slug' => 'config-not-found',
            'label' => 'label.guided_project_config_not_found',
            'description' => 'description.guided_project_config_not_found',
            'translation_domain' => 'config',
            // Slipped between the maintenance rehearsal and the url metadata, next to the redirects this walks to rather than appended after the last of them
            'order' => 1040,
            // The bar NotFoundCrudController sets on its own index and on its "createRedirect", and the one RedirectCrudController sets on the "new" this ends up on
            'role' => $this->configService->get('site-role-editor'),
            'steps' => [
                [
                    'label' => 'label.guided_step_config_not_found_open',
                    'description' => 'description.guided_step_config_not_found_open',
                    'narration' => 'narration.guided_step_config_not_found_open',
                    'url' => $this->indexUrl(NotFoundCrudController::class),
                ],
                [
                    // Sorted by "lastSeen" descending (see NotFoundCrudController::configureCrud()), so the first row EasyAdmin marks with its entity id is the link that broke most recently
                    'label' => 'label.guided_step_config_not_found_row',
                    'description' => 'description.guided_step_config_not_found_row',
                    'narration' => 'narration.guided_step_config_not_found_row',
                    'highlight' => 'tr[data-id]',
                ],
                [
                    // The site's own broken links against the stale ones other sites publish, which are not fixed the same way (see NotFoundCrudController::configureFilters())
                    'label' => 'label.guided_step_config_not_found_internal',
                    'description' => 'description.guided_step_config_not_found_internal',
                    'narration' => 'narration.guided_step_config_not_found_internal',
                    'highlight' => 'tr[data-id] td[data-column="internal"]',
                ],
                [
                    // A custom action, so EasyAdmin names its button after it just the same - it opens RedirectCrudController's "new" with the dead path already set (see its createEntity())
                    'label' => 'label.guided_step_config_not_found_create',
                    'description' => 'description.guided_step_config_not_found_create',
                    'narration' => 'narration.guided_step_config_not_found_create',
                    'highlight' => '.action-createRedirect',
                ],
                [
                    'label' => 'label.guided_step_config_not_found_from',
                    'description' => 'description.guided_step_config_not_found_from',
                    'narration' => 'narration.guided_step_config_not_found_from',
                    'highlight' => '#Redirect_fromPath',
                ],
                [
                    'label' => 'label.guided_step_config_not_found_to',
                    'description' => 'description.guided_step_config_not_found_to',
                    'narration' => 'narration.guided_step_config_not_found_to',
                    'highlight' => '#Redirect_toUrl',
                ],
                [
                    'label' => 'label.guided_step_config_not_found_save',
                    'narration' => 'narration.guided_step_config_not_found_save',
                    'highlight' => '.action-saveAndReturn',
                ],
                [
                    'label' => 'label.guided_step_config_not_found_done',
                    'description' => 'description.guided_step_config_not_found_done',
                    'narration' => 'narration.guided_step_config_not_found_done',
                ],
            ],
        ];
    }

    // Who did what and when, read rather than written: nothing on this screen changes anything, so the walk stops at finding a row
    private function activityLogProject(): array
    {
        return [
            'slug' => 'config-activity-log',
            'label' => 'label.guided_project_config_activity_log',
            'description' => 'description.guided_project_config_activity_log',
            'translation_domain' => 'config',
            // After the imports, whose rows are among what this screen shows, and before the pruning that closes the list
            'order' => 1095,
            // The bar ActivityLogCrudController sets on its own index
            'role' => $this->configService->get('site-role-admin'),
            'steps' => [
                [
                    'label' => 'label.guided_step_config_activity_log_open',
                    'description' => 'description.guided_step_config_activity_log_open',
                    'narration' => 'narration.guided_step_config_activity_log_open',
                    'url' => $this->indexUrl(ActivityLogCrudController::class),
                ],
                [
                    // Sorted by "occurredAt" descending (see ActivityLogCrudController::configureCrud()), so the first row is the latest thing done
                    'label' => 'label.guided_step_config_activity_log_row',
                    'description' => 'description.guided_step_config_activity_log_row',
                    'narration' => 'narration.guided_step_config_activity_log_row',
                    'highlight' => 'tr[data-id]',
                ],
                [
                    'label' => 'label.guided_step_config_activity_log_changes',
                    'description' => 'description.guided_step_config_activity_log_changes',
                    'narration' => 'narration.guided_step_config_activity_log_changes',
                    'highlight' => 'tr[data-id] td[data-column="changes"]',
                ],
                [
                    // EasyAdmin's filters button, which names no action of its own (see UiGuidedProjectProvider)
                    'label' => 'label.guided_step_config_activity_log_filter',
                    'description' => 'description.guided_step_config_activity_log_filter',
                    'narration' => 'narration.guided_step_config_activity_log_filter',
                    'highlight' => '[data-bs-target="#modal-filters"]',
                ],
                [
                    'label' => 'label.guided_step_config_activity_log_done',
                    'description' => 'description.guided_step_config_activity_log_done',
                    'narration' => 'narration.guided_step_config_activity_log_done',
                ],
            ],
        ];
    }

    // A redirect written by hand rather than from a dead link, the one place a whole folder is moved at once with a trailing "*"
    private function redirectProject(): array
    {
        return [
            'slug' => 'config-redirect',
            'label' => 'label.guided_project_config_redirect',
            'description' => 'description.guided_project_config_redirect',
            'translation_domain' => 'config',
            // Right after the dead links, the same screen reached from its own index rather than from a row of theirs
            'order' => 1045,
            // The bar RedirectCrudController sets on its index and its "new"
            'role' => $this->configService->get('site-role-editor'),
            'steps' => [
                [
                    'label' => 'label.guided_step_config_redirect_open',
                    'description' => 'description.guided_step_config_redirect_open',
                    'narration' => 'narration.guided_step_config_redirect_open',
                    'url' => $this->indexUrl(RedirectCrudController::class),
                ],
                [
                    'label' => 'label.guided_step_config_redirect_new',
                    'narration' => 'narration.guided_step_config_redirect_new',
                    'highlight' => '.action-new',
                ],
                [
                    // Only a row ending on "*" covers what sits below it, the others naming one url alone (see RedirectSubscriber::resolve())
                    'label' => 'label.guided_step_config_redirect_from',
                    'description' => 'description.guided_step_config_redirect_from',
                    'narration' => 'narration.guided_step_config_redirect_from',
                    'highlight' => '#Redirect_fromPath',
                ],
                [
                    'label' => 'label.guided_step_config_redirect_to',
                    'description' => 'description.guided_step_config_redirect_to',
                    'narration' => 'narration.guided_step_config_redirect_to',
                    'highlight' => '#Redirect_toUrl',
                ],
                [
                    'label' => 'label.guided_step_config_redirect_permanent',
                    'description' => 'description.guided_step_config_redirect_permanent',
                    'narration' => 'narration.guided_step_config_redirect_permanent',
                    'highlight' => '#Redirect_permanent',
                ],
                [
                    // A row ticked "gone" answers 410 and needs no destination (see RedirectSubscriber)
                    'label' => 'label.guided_step_config_redirect_gone',
                    'description' => 'description.guided_step_config_redirect_gone',
                    'narration' => 'narration.guided_step_config_redirect_gone',
                    'highlight' => '#Redirect_gone',
                ],
                [
                    'label' => 'label.guided_step_config_redirect_save',
                    'narration' => 'narration.guided_step_config_redirect_save',
                    'highlight' => '.action-saveAndReturn',
                ],
                [
                    'label' => 'label.guided_step_config_redirect_done',
                    'description' => 'description.guided_step_config_redirect_done',
                    'narration' => 'narration.guided_step_config_redirect_done',
                ],
            ],
        ];
    }

    // The screen the failed messages alert opens, also linked under "Avancé": what to replay, what to drop
    private function messengerFailedProject(): array
    {
        return [
            'slug' => 'config-messenger-failed',
            'label' => 'label.guided_project_config_messenger_failed',
            'description' => 'description.guided_project_config_messenger_failed',
            'translation_domain' => 'config',
            'order' => 1080,
            // An admin opens the screen but is only told the failure is already signaled, the buttons this walks being a super admin's (see MessengerFailedController)
            'role' => 'ROLE_SUPER_ADMIN',
            'steps' => [
                [
                    'label' => 'label.guided_step_config_messenger_failed_open',
                    'description' => 'description.guided_step_config_messenger_failed_open',
                    'narration' => 'narration.guided_step_config_messenger_failed_open',
                    'url' => $this->urlGenerator->generate('management_config_messenger_failed'),
                ],
                [
                    // One error repeated across many messages is one cause, dropped at once from the table above the detail - walked first, the cause shared by many before the message standing alone
                    'label' => 'label.guided_step_config_messenger_failed_group',
                    'description' => 'description.guided_step_config_messenger_failed_group',
                    'narration' => 'narration.guided_step_config_messenger_failed_group',
                    'highlight' => '[data-messenger-delete-group]',
                ],
                [
                    'label' => 'label.guided_step_config_messenger_failed_retry',
                    'description' => 'description.guided_step_config_messenger_failed_retry',
                    'narration' => 'narration.guided_step_config_messenger_failed_retry',
                    'highlight' => '[data-messenger-retry]',
                ],
                [
                    'label' => 'label.guided_step_config_messenger_failed_delete',
                    'description' => 'description.guided_step_config_messenger_failed_delete',
                    'narration' => 'narration.guided_step_config_messenger_failed_delete',
                    'highlight' => '[data-messenger-delete]',
                ],
                [
                    // Runs the nightly cleanup at once, dropping the minor failures past their retention
                    'label' => 'label.guided_step_config_messenger_failed_purge',
                    'description' => 'description.guided_step_config_messenger_failed_purge',
                    'narration' => 'narration.guided_step_config_messenger_failed_purge',
                    'highlight' => 'form[action$="/messenger-failed/purge"] button',
                ],
            ],
        ];
    }

    // Where every setting of every bundle lives, which is the first thing to find on a back office one doesn't know
    private function settingsProject(): array
    {
        $steps = [
            [
                'label' => 'label.guided_step_config_settings_open',
                'description' => 'description.guided_step_config_settings_open',
                'narration' => 'narration.guided_step_config_settings_open',
                'url' => $this->indexUrl(ConfigCrudController::class),
            ],
            [
                'label' => 'label.guided_step_config_settings_group',
                'description' => 'description.guided_step_config_settings_group',
                'narration' => 'narration.guided_step_config_settings_group',
                // The group links carry a marker of their own: the screen holds one tbody per band, whose first row is a heading with no link at all, and the "empty entries" row above them is a state rather than a group (see config_crud_groups.html.twig)
                'highlight' => '[data-config-group-link]',
            ],
            [
                'label' => 'label.guided_step_config_settings_entry',
                'description' => 'description.guided_step_config_settings_entry',
                'narration' => 'narration.guided_step_config_settings_entry',
                'highlight' => '.action-edit',
            ],
            [
                'label' => 'label.guided_step_config_settings_value',
                'description' => 'description.guided_step_config_settings_value',
                'narration' => 'narration.guided_step_config_settings_value',
                'highlight' => '[data-guided-config-value]',
            ],
        ];

        $steps[] = [
            'label' => 'label.guided_step_config_settings_save',
            'narration' => 'narration.guided_step_config_settings_save',
            'highlight' => '.action-saveAndReturn',
        ];

        // Back on the list, the "translate" button is drawn on a site declaring several languages alone, and only on a row a language can change (see ConfigCrudController::configureActions()) - so it points at a setting the language tabs exist for, where the edit button may have opened any
        if ($this->siteLocales->isMultilingual()) {
            $steps[] = [
                'label' => 'label.guided_step_config_settings_translate',
                'description' => 'description.guided_step_config_settings_translate',
                'narration' => 'narration.guided_step_config_settings_translate',
                'highlight' => '.action-translate',
            ];
        }

        $steps[] = [
            'label' => 'label.guided_step_config_settings_alerts',
            'description' => 'description.guided_step_config_settings_alerts',
            'narration' => 'narration.guided_step_config_settings_alerts',
        ];
        // Closes on the one thing this screen never shows: an entry of the "system" group whose effect lands on the visitor rather than on the administrator reading it. No url and no highlight - it names no entry in particular, the project teaching how to reach any of the eighty rather than what each one does
        $steps[] = [
            'label' => 'label.guided_step_config_settings_visitor',
            'description' => 'description.guided_step_config_settings_visitor',
            'narration' => 'narration.guided_step_config_settings_visitor',
        ];

        return [
            'slug' => 'config-settings',
            'label' => 'label.guided_project_config_settings',
            'description' => 'description.guided_project_config_settings',
            'translation_domain' => 'config',
            'order' => 1010,
            // The bar ConfigCrudController sets on its own index and edit
            'role' => $this->configService->get('site-role-admin'),
            'steps' => $steps,
        ];
    }

    // What the site answers to a visitor, checked from the outside rather than taken on trust
    private function healthCheckProject(): array
    {
        return [
            'slug' => 'config-health-check',
            'label' => 'label.guided_project_config_health_check',
            'description' => 'description.guided_project_config_health_check',
            'translation_domain' => 'config',
            'order' => 1020,
            // The bar every action of HealthCheckController sets on itself
            'role' => $this->configService->get('site-role-admin'),
            'steps' => [
                [
                    'label' => 'label.guided_step_config_health_check_open',
                    'description' => 'description.guided_step_config_health_check_open',
                    'narration' => 'narration.guided_step_config_health_check_open',
                    'url' => $this->urlGenerator->generate('management_health_check_index'),
                ],
                [
                    'label' => 'label.guided_step_config_health_check_run',
                    'description' => 'description.guided_step_config_health_check_run',
                    'narration' => 'narration.guided_step_config_health_check_run',
                    'highlight' => 'form[action$="/health-check/run"] button',
                ],
                [
                    'label' => 'label.guided_step_config_health_check_read',
                    'description' => 'description.guided_step_config_health_check_read',
                    'narration' => 'narration.guided_step_config_health_check_read',
                    'highlight' => '[data-controller="health-check-table"]',
                ],
                [
                    // The pencil a row and each piece of advice carry, opening the very screen - or field - to fix (see health_check/_table.html.twig)
                    'label' => 'label.guided_step_config_health_check_edit',
                    'description' => 'description.guided_step_config_health_check_edit',
                    'narration' => 'narration.guided_step_config_health_check_edit',
                    'highlight' => '.health-check-edit-link',
                ],
                [
                    'label' => 'label.guided_step_config_health_check_fix',
                    'description' => 'description.guided_step_config_health_check_fix',
                    'narration' => 'narration.guided_step_config_health_check_fix',
                    // Drawn on a warning or an error row alone, the ones there is something to declare dealt with
                    'highlight' => '[data-health-check-acknowledge]',
                ],
                [
                    'label' => 'label.guided_step_config_health_check_again',
                    'description' => 'description.guided_step_config_health_check_again',
                    'narration' => 'narration.guided_step_config_health_check_again',
                ],
                [
                    'label' => 'label.guided_step_config_health_check_mail',
                    'description' => 'description.guided_step_config_health_check_mail',
                    'narration' => 'narration.guided_step_config_health_check_mail',
                ],
            ],
        ];
    }

    // Rehearsed on a quiet day rather than discovered on the day it's needed
    private function maintenanceProject(): array
    {
        return [
            'slug' => 'config-maintenance',
            'label' => 'label.guided_project_config_maintenance',
            'description' => 'description.guided_project_config_maintenance',
            'translation_domain' => 'config',
            'order' => 1030,
            // The bar the maintenance toggle shortcut declares, and the settings screen it links back to
            'role' => $this->configService->get('site-role-admin'),
            'steps' => [
                [
                    'label' => 'label.guided_step_config_maintenance_open',
                    'description' => 'description.guided_step_config_maintenance_open',
                    'narration' => 'narration.guided_step_config_maintenance_open',
                    'url' => $this->urlGenerator->generate('management'),
                ],
                [
                    'label' => 'label.guided_step_config_maintenance_enable',
                    'description' => 'description.guided_step_config_maintenance_enable',
                    'narration' => 'narration.guided_step_config_maintenance_enable',
                    'highlight' => 'form[action$="/config/maintenance-toggle"] button',
                ],
                [
                    'label' => 'label.guided_step_config_maintenance_check',
                    'description' => 'description.guided_step_config_maintenance_check',
                    'narration' => 'narration.guided_step_config_maintenance_check',
                ],
                [
                    'label' => 'label.guided_step_config_maintenance_disable',
                    'description' => 'description.guided_step_config_maintenance_disable',
                    'narration' => 'narration.guided_step_config_maintenance_disable',
                    'highlight' => 'form[action$="/config/maintenance-toggle"] button',
                ],
                [
                    'label' => 'label.guided_step_config_maintenance_done',
                    'description' => 'description.guided_step_config_maintenance_done',
                    'narration' => 'narration.guided_step_config_maintenance_done',
                ],
            ],
        ];
    }

    // A safeguard switched from a tile, which nothing else explains: what the code asks of an admin, and for how long a device is spared it
    private function loginCodeProject(): array
    {
        return [
            'slug' => 'config-login-code',
            'label' => 'label.guided_project_config_login_code',
            'description' => 'description.guided_project_config_login_code',
            'translation_domain' => 'config',
            'order' => 1035,
            // The bar the login code toggle shortcut declares
            'role' => $this->configService->get('site-role-admin'),
            'steps' => [
                [
                    'label' => 'label.guided_step_config_login_code_open',
                    'description' => 'description.guided_step_config_login_code_open',
                    'narration' => 'narration.guided_step_config_login_code_open',
                    'url' => $this->urlGenerator->generate('management'),
                ],
                [
                    'label' => 'label.guided_step_config_login_code_enable',
                    'description' => 'description.guided_step_config_login_code_enable',
                    'narration' => 'narration.guided_step_config_login_code_enable',
                    'highlight' => 'form[action$="/config/login-code-toggle"] button',
                ],
                [
                    'label' => 'label.guided_step_config_login_code_done',
                    'description' => 'description.guided_step_config_login_code_done',
                    'narration' => 'narration.guided_step_config_login_code_done',
                ],
            ],
        ];
    }

    // The one toggle whose "off" is the state to watch: a site letting nobody register looks exactly like one that works
    private function registrationProject(): array
    {
        return [
            'slug' => 'config-registration',
            'label' => 'label.guided_project_config_registration',
            'description' => 'description.guided_project_config_registration',
            'translation_domain' => 'config',
            // Beside the two other dashboard toggles, before the dead links
            'order' => 1038,
            // The bar the registration toggle shortcut declares
            'role' => $this->configService->get('site-role-admin'),
            'steps' => [
                [
                    'label' => 'label.guided_step_config_registration_open',
                    'description' => 'description.guided_step_config_registration_open',
                    'narration' => 'narration.guided_step_config_registration_open',
                    'url' => $this->urlGenerator->generate('management'),
                ],
                [
                    'label' => 'label.guided_step_config_registration_toggle',
                    'description' => 'description.guided_step_config_registration_toggle',
                    'narration' => 'narration.guided_step_config_registration_toggle',
                    'highlight' => 'form[action$="/config/user-registration-enabled-toggle"] button',
                ],
                // No highlight: the approval is an entry of the Settings screen, which this dashboard does not show
                [
                    'label' => 'label.guided_step_config_registration_approval',
                    'description' => 'description.guided_step_config_registration_approval',
                    'narration' => 'narration.guided_step_config_registration_approval',
                ],
                [
                    'label' => 'label.guided_step_config_registration_done',
                    'description' => 'description.guided_step_config_registration_done',
                    'narration' => 'narration.guided_step_config_registration_done',
                ],
            ],
        ];
    }

    // The listings no entity carries speak for themselves nowhere else: left empty, a search result or a shared link shows the url and nothing more
    private function urlMetadataProject(): array
    {
        return [
            'slug' => 'config-url-metadata',
            'label' => 'label.guided_project_config_url_metadata',
            'description' => 'description.guided_project_config_url_metadata',
            'translation_domain' => 'config',
            'order' => 1050,
            // The bar UrlMetadataCrudController sets on its own index and edit, this one being the editor's
            'role' => $this->configService->get('site-role-editor'),
            'steps' => [
                [
                    'label' => 'label.guided_step_config_url_metadata_open',
                    'description' => 'description.guided_step_config_url_metadata_open',
                    'narration' => 'narration.guided_step_config_url_metadata_open',
                    'url' => $this->indexUrl(UrlMetadataCrudController::class),
                ],
                [
                    // Edit and not new: the rows are created by the c975l:url-metadata:sync command from what the bundles declare, Action::NEW being disabled on purpose (see UrlMetadataCrudController::configureActions())
                    'label' => 'label.guided_step_config_url_metadata_edit',
                    'description' => 'description.guided_step_config_url_metadata_edit',
                    'narration' => 'narration.guided_step_config_url_metadata_edit',
                    'highlight' => '.action-edit',
                ],
                [
                    'label' => 'label.guided_step_config_url_metadata_title',
                    'description' => 'description.guided_step_config_url_metadata_title',
                    'narration' => 'narration.guided_step_config_url_metadata_title',
                    'highlight' => '#UrlMetadata_title',
                ],
                [
                    'label' => 'label.guided_step_config_url_metadata_summary',
                    'description' => 'description.guided_step_config_url_metadata_summary',
                    'narration' => 'narration.guided_step_config_url_metadata_summary',
                    'highlight' => '#UrlMetadata_summarySocialNetwork',
                ],
                [
                    'label' => 'label.guided_step_config_url_metadata_image',
                    'description' => 'description.guided_step_config_url_metadata_image',
                    'narration' => 'narration.guided_step_config_url_metadata_image',
                    'highlight' => '#UrlMetadata_ogImage',
                ],
                [
                    'label' => 'label.guided_step_config_url_metadata_save',
                    'narration' => 'narration.guided_step_config_url_metadata_save',
                    'highlight' => '.action-saveAndReturn',
                ],
                [
                    'label' => 'label.guided_step_config_url_metadata_done',
                    'description' => 'description.guided_step_config_url_metadata_done',
                    'narration' => 'narration.guided_step_config_url_metadata_done',
                ],
            ],
        ];
    }

    // What search engines and AI crawlers read of the site, rewritten from three tiles rather than waiting for the night
    private function seoProject(): array
    {
        return [
            'slug' => 'config-seo',
            'label' => 'label.guided_project_config_seo',
            'description' => 'description.guided_project_config_seo',
            'translation_domain' => 'config',
            // Right after the url metadata, the other half of what a search engine reads
            'order' => 1055,
            // The bar the three tiles it walks declare
            'role' => 'ROLE_SUPER_ADMIN',
            'steps' => [
                [
                    'label' => 'label.guided_step_config_seo_open',
                    'description' => 'description.guided_step_config_seo_open',
                    'narration' => 'narration.guided_step_config_seo_open',
                    'url' => $this->urlGenerator->generate('management'),
                ],
                [
                    'label' => 'label.guided_step_config_seo_sitemaps',
                    'description' => 'description.guided_step_config_seo_sitemaps',
                    'narration' => 'narration.guided_step_config_seo_sitemaps',
                    'highlight' => 'form[action$="/config/sitemaps-create"] button',
                ],
                [
                    // Not scheduled, unlike the sitemaps and the files: the list it reads changes when new crawlers appear, not every night
                    'label' => 'label.guided_step_config_seo_crawlers',
                    'description' => 'description.guided_step_config_seo_crawlers',
                    'narration' => 'narration.guided_step_config_seo_crawlers',
                    'highlight' => 'form[action$="/config/seo-crawlers-update"] button',
                ],
                [
                    // Last, so robots.txt carries the crawlers the step above just added
                    'label' => 'label.guided_step_config_seo_files',
                    'description' => 'description.guided_step_config_seo_files',
                    'narration' => 'narration.guided_step_config_seo_files',
                    'highlight' => 'form[action$="/config/seo-files-create"] button',
                ],
            ],
        ];
    }

    // The upstream half of config-content-import: the whole site in one zip, which no screen opens but a dashboard tile
    private function contentExportProject(): array
    {
        return [
            'slug' => 'config-content-export',
            'label' => 'label.guided_project_config_content_export',
            'description' => 'description.guided_project_config_content_export',
            'translation_domain' => 'config',
            // Right before the import it feeds, no renumbering needed
            'order' => 1085,
            // The bar the "export sync all" shortcut declares, and ConfigShortcutController::exportSyncAll() checks
            'role' => $this->configService->get('site-role-admin'),
            'steps' => [
                [
                    'label' => 'label.guided_step_config_content_export_open',
                    'description' => 'description.guided_step_config_content_export_open',
                    'narration' => 'narration.guided_step_config_content_export_open',
                    'url' => $this->urlGenerator->generate('management'),
                ],
                [
                    'label' => 'label.guided_step_config_content_export_download',
                    'description' => 'description.guided_step_config_content_export_download',
                    'narration' => 'narration.guided_step_config_content_export_download',
                    'highlight' => 'form[action$="/config/export-sync-all-shortcut"] button',
                ],
                [
                    'label' => 'label.guided_step_config_content_export_carry',
                    'description' => 'description.guided_step_config_content_export_carry',
                    'narration' => 'narration.guided_step_config_content_export_carry',
                ],
            ],
        ];
    }

    // The other end of a list's "export selection" action, written straight into this environment's database, production included
    private function contentImportProject(): array
    {
        return [
            'slug' => 'config-content-import',
            'label' => 'label.guided_project_config_content_import',
            'description' => 'description.guided_project_config_content_import',
            'translation_domain' => 'config',
            'order' => 1090,
            // The screen and its menu link open to a super admin alone (see ContentImportController)
            'role' => 'ROLE_SUPER_ADMIN',
            'steps' => [
                [
                    'label' => 'label.guided_step_config_content_import_open',
                    'description' => 'description.guided_step_config_content_import_open',
                    'narration' => 'narration.guided_step_config_content_import_open',
                    'url' => $this->urlGenerator->generate(ContentImportController::IMPORT_ROUTE),
                ],
                [
                    'label' => 'label.guided_step_config_content_import_file',
                    'description' => 'description.guided_step_config_content_import_file',
                    'narration' => 'narration.guided_step_config_content_import_file',
                    'highlight' => '[data-content-import-file]',
                ],
                [
                    'label' => 'label.guided_step_config_content_import_submit',
                    'description' => 'description.guided_step_config_content_import_submit',
                    'narration' => 'narration.guided_step_config_content_import_submit',
                    'highlight' => '[data-content-import-submit]',
                ],
                [
                    'label' => 'label.guided_step_config_content_import_check',
                    'description' => 'description.guided_step_config_content_import_check',
                    'narration' => 'narration.guided_step_config_content_import_check',
                ],
            ],
        ];
    }

    // The entries no configs*.json declares anymore, listed before anything is deleted - the dashboard counterpart of c975l:config:prune
    private function pruneProject(): array
    {
        return [
            'slug' => 'config-prune',
            'label' => 'label.guided_project_config_prune',
            'description' => 'description.guided_project_config_prune',
            'translation_domain' => 'config',
            'order' => 1100,
            // The dashboard tile and the screen open to a super admin alone (see ConfigPruneController)
            'role' => 'ROLE_SUPER_ADMIN',
            'steps' => [
                [
                    'label' => 'label.guided_step_config_prune_open',
                    'description' => 'description.guided_step_config_prune_open',
                    'narration' => 'narration.guided_step_config_prune_open',
                    'url' => $this->urlGenerator->generate(ConfigPruneController::INDEX_ROUTE),
                ],
                [
                    // Drawn only when there is something obsolete, every row already ticked
                    'label' => 'label.guided_step_config_prune_review',
                    'description' => 'description.guided_step_config_prune_review',
                    'narration' => 'narration.guided_step_config_prune_review',
                    'highlight' => '[data-config-prune-table]',
                ],
                [
                    'label' => 'label.guided_step_config_prune_delete',
                    'description' => 'description.guided_step_config_prune_delete',
                    'narration' => 'narration.guided_step_config_prune_delete',
                    'highlight' => '[data-config-prune-delete]',
                ],
            ],
        ];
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
