<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Management;

// Implement to offer a bundle front route as a Menu item target, usable without SiteBundle
interface LinkableRouteProviderInterface
{
    // The routes this bundle offers as a menu target, [] if none - keys, per-row entries, 'picker_label' and 'locales' all described in the readme, which the class header above points at
    /** @return array<string, array{label: string, translation_domain: string|false, route?: string, params?: array<string, string|int>, picker_label?: string, locales?: list<string>}> */
    public function getLinkableRoutes(): array;
}
