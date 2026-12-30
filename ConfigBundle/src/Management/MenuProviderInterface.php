<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Management;

interface MenuProviderInterface
{
    // Optional 'tier' and 'icon' per section, the tier defaulting only its own items and the first merged provider winning
    /** @return array{label: string, translation_domain: string, tier?: 'essential'|'advanced', icon?: string} */
    public function getMenuSection(): array;

    // Menu keys: 'first', 'controller', 'role' matching the screen, 'tier', 'description', 'narration' and 'creatable'
    /** @return array<string, array{controller: class-string, label: string, translation_domain: string, icon: string, action?: string, role?: string, tier?: 'essential'|'advanced', description?: string, narration?: string, creatable?: bool, first?: bool}> slug => menu item */
    public function getMenus(): array;

    // Links with 'name' or 'url', optional 'role', 'target' (to "Liens"), 'pinned', 'label_parameters', 'tier' and tour texts
    /** @return array<string, array{name?: string, url?: string, label: string, translation_domain: string, icon: string, role?: string, target?: string, tier?: 'essential'|'advanced', pinned?: bool, label_parameters?: array<string, string>, description?: string, narration?: string}> slug => link (slugs are merged across every provider, so keep them bundle-specific) */
    public function getLinks(): array;
}
