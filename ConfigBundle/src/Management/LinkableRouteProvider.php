<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Management;

use c975L\ConfigBundle\Security\ChildProfileLoader;
use c975L\ConfigBundle\Service\SiteLocales;

// Exposes the dashboard and account routes as menu targets, access gated by their controllers
class LinkableRouteProvider implements LinkableRouteProviderInterface
{
    public function __construct(
        private readonly SiteLocales $siteLocales,
        private readonly ChildProfileLoader $childProfileLoader,
    ) {
    }

    public function getLinkableRoutes(): array
    {
        $routes = [
            'management' => [
                'label' => 'label.dashboard',
                'translation_domain' => 'config',
            ],
            // In every language the site declares, the member's own data not being content written in one of them (see AccountController)
            'config_account' => [
                'label' => 'label.my_account',
                'translation_domain' => 'config',
                'locales' => $this->siteLocales->all(),
            ],
        ];

        // The parent's page of their children's profiles, on a site offering them only (see ChildController)
        if ($this->childProfileLoader->isEnabled()) {
            $routes['config_children'] = [
                'label' => 'label.children_title',
                'translation_domain' => 'config',
                'locales' => $this->siteLocales->all(),
            ];
        }

        return $routes;
    }
}
