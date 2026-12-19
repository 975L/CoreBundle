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
use c975L\ConfigBundle\Controller\Management\InvitationCrudController;
use c975L\ConfigBundle\Controller\Management\NotFoundCrudController;
use c975L\ConfigBundle\Controller\Management\RedirectCrudController;
use c975L\ConfigBundle\Controller\Management\UserCrudController;
use c975L\ConfigBundle\Security\Voter\BackOfficeAccessVoter;
use c975L\ConfigBundle\Service\ConfigServiceInterface;

// To add a MenuProvider, you need to: add the Management Folder in the src/ folder of your bundle; create a MenuProvider.php file in it with a class that implements MenuProviderInterface, providing getMenuSection(), getMenus() and getLinks() methods; getLinks() can return [] if your bundle has no links to routes to expose (all bundles' links are merged into a single alphabetically-sorted section); add the declaration of the Management folder in the services.yaml file of your bundle; ConfigBundle will automatically detect the MenuProvider and add it to the menu of EasyAdmin

class MenuProvider implements MenuProviderInterface
{
    public function __construct(
        private readonly ConfigServiceInterface $configService,
    ) {
    }

    public function getMenuSection(): array
    {
        return [
            'label' => 'label.management',
            'translation_domain' => 'site',
            'icon' => 'fas fa-sliders',
        ];
    }

    public function getMenus(): array
    {
        return [
            'config' => [
                'controller' => ConfigCrudController::class,
                'label' => 'label.config',
                'narration' => 'narration.config',
                'translation_domain' => 'config',
                'icon' => 'fa fa-cog',
                'description' => 'description.config',
            ],
            // Declared here rather than by SiteBundle as it used to be: an app running Config+Ui plus a satellite bundle but no site foundation still has accounts to manage
            'user' => [
                'controller' => UserCrudController::class,
                'label' => 'label.users',
                'narration' => 'narration.users',
                'translation_domain' => 'config',
                'icon' => 'fas fa-users',
                // Same key as user_crud_index.html.twig/user_crud_edit.html.twig's own explanatory text - one text, reused, not a separate onboarding-only string (see MenuProviderInterface::getMenus())
                'description' => 'label.info_user',
            ],
            'invitation' => [
                'controller' => InvitationCrudController::class,
                'label' => 'label.invitations',
                'narration' => 'narration.invitations',
                'translation_domain' => 'config',
                'icon' => 'fas fa-envelope-open-text',
                'role' => $this->configService->get('site-role-admin'),
                'description' => 'label.info_invitation',
            ],
            // Sits next to the redirects and one tier down for the same reason: what the screen lists is the paths a redirect is missing on (see NotFoundCrudController), which is the same job seen from the other end
            'not_found' => [
                'controller' => NotFoundCrudController::class,
                // Lists what happened rather than what an admin makes: empty, it is no feature left unused (see UnusedFeatureBuilder)
                'creatable' => false,
                'label' => 'label.not_founds',
                'narration' => 'narration.not_founds',
                'translation_domain' => 'config',
                'icon' => 'fas fa-link-slash',
                'tier' => 'advanced',
                'role' => $this->configService->get('site-role-editor'),
                'description' => 'label.info_not_found',
            ],
            // Also declared here rather than by SiteBundle: a url that changed needs a redirect whether it was a Page's or a product's, and the rows answer before the router, so they never depended on page management
            'redirect' => [
                'controller' => RedirectCrudController::class,
                'label' => 'label.redirects',
                'narration' => 'narration.redirects',
                'translation_domain' => 'config',
                'icon' => 'fas fa-arrow-right',
                'tier' => 'advanced',
                // The bar RedirectCrudController sets on its own index and edit - a url that moved is the editor's business, whoever published the page it pointed at
                'role' => $this->configService->get('site-role-editor'),
                'description' => 'label.info_redirect',
            ],
            // Each account its own tokens, an agent acting with that account's rights (see AgentTokenCrudController)
            'agent_token' => [
                'controller' => AgentTokenCrudController::class,
                'label' => 'label.agent_tokens',
                'narration' => 'narration.agent_tokens',
                'translation_domain' => 'config',
                'icon' => 'fas fa-robot',
                'tier' => 'advanced',
                'role' => $this->configService->get('site-role-contributor'),
                'description' => 'label.info_agent_token',
            ],
            // Admin rather than editor: the screen tells what each colleague did (see ActivityLogCrudController)
            'activity_log' => [
                'controller' => ActivityLogCrudController::class,
                // Lists what happened rather than what an admin makes: empty, it is no feature left unused (see UnusedFeatureBuilder)
                'creatable' => false,
                'label' => 'label.activity_logs',
                'narration' => 'narration.activity_logs',
                'translation_domain' => 'config',
                'icon' => 'fas fa-clock-rotate-left',
                'tier' => 'advanced',
                'role' => $this->configService->get('site-role-admin'),
                'description' => 'label.info_activity_log',
            ],
        ];
    }

    public function getLinks(): array
    {
        $links = [
            'whatsnew' => [
                'label' => 'label.whatsnew',
                'narration' => 'narration.whatsnew',
                'name' => 'management_whatsnew_index',
                'translation_domain' => 'config',
                'icon' => 'fa fa-bullhorn',
                // Same gate as the screen itself (see WhatsNewController) - without the very same key, an admin carrying no editor role passes the voter but never sees the link, no role_hierarchy being shipped
                'role' => BackOfficeAccessVoter::ACCESS,
                'description' => 'description.whatsnew',
            ],
            'health_check' => [
                'label' => 'label.health_check',
                'narration' => 'narration.health_check',
                'name' => 'management_health_check_index',
                'translation_domain' => 'config',
                'icon' => 'fa fa-heart-pulse',
                // Same gate as every action of HealthCheckController, and for the same reason as the link above
                'role' => $this->configService->get('site-role-admin'),
                'description' => 'description.health_check',
            ],
            'content_import' => [
                'label' => 'label.content_import',
                'narration' => 'narration.content_import',
                'name' => 'management_content_import_index',
                'translation_domain' => 'config',
                'icon' => 'fa fa-file-import',
                'role' => 'ROLE_SUPER_ADMIN',
                // Same key as content_import.html.twig's own explanatory text
                'description' => 'label.content_import_help',
            ],
            // Empty most of the time, so tucked under "Avancé": the alert stays the way in when something failed, this the way back to it once dismissed
            'messenger_failed' => [
                'label' => 'label.messenger_failed',
                'narration' => 'narration.messenger_failed',
                'name' => 'management_config_messenger_failed',
                'translation_domain' => 'config',
                'icon' => 'fas fa-envelope-circle-check',
                'tier' => 'advanced',
                // Same gate as MessengerFailedController::index(), which shows an admin the reassuring message and a super admin the detail
                'role' => $this->configService->get('site-role-admin'),
                'description' => 'description.messenger_failed',
            ],
        ];

        // Link to the site itself, using its own "name"/"url" configs - pinned so it always stays at the very bottom of the links section, regardless of its label; omitted while the site's url isn't configured yet
        $siteUrl = $this->configService->get('site-url');
        if ($siteUrl) {
            $links['site'] = [
                'label' => 'label.site_link',
                'narration' => 'narration.site_link',
                'label_parameters' => ['%name%' => $this->configService->get('site-name') ?: $siteUrl],
                'url' => $siteUrl,
                'translation_domain' => 'config',
                'icon' => 'fa fa-globe',
                'target' => '_blank',
                'pinned' => true,
                // No local page to reuse text from (leaves the admin entirely) - its own dedicated key
                'description' => 'description.site_link',
            ];
        }

        return $links;
    }
}
