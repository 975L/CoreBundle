<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Service;

use c975L\UiBundle\Contract\BundleScriptAdminProviderInterface;

// ConfigBundle's first admin-only JS (onboarding tour), tagged 'ui.admin_script' like UiBundle and SiteBundle's
class ScriptProvider implements BundleScriptAdminProviderInterface
{
    public function getAdminScripts(): array
    {
        return [
            '@c975l/config-bundle/controllers-admin.js',
        ];
    }
}
