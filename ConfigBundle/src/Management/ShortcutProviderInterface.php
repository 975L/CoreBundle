<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Management;

interface ShortcutProviderInterface
{
    // Shared category constants so grouped labels across bundles cannot drift
    public const CATEGORY_EXPORT = ['label' => 'label.shortcuts_category_export', 'translation_domain' => 'config'];
    public const CATEGORY_MAINTENANCE = ['label' => 'label.shortcuts_category_maintenance', 'translation_domain' => 'config'];
    public const CATEGORY_SITE = ['label' => 'label.shortcuts_category_site', 'translation_domain' => 'config'];
    // Row of on/off toggles, states worth signalling painted as warnings
    public const CATEGORY_TOGGLE = ['label' => 'label.shortcuts_category_toggle', 'translation_domain' => 'config'];

    // POST with CSRF unless 'method' GET, with 'active', optional 'warning', 'role' and 'category'
    /** @return list<array{label: string, icon: string, route: string, active: bool, warning?: bool, role?: string, category?: array{label: string, translation_domain: string}, method?: 'GET'|'POST'}> */
    public function getShortcuts(): array;
}
