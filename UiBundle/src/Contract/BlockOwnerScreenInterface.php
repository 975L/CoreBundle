<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Contract;

// The role and block picker context of the owner's screen, so MCP tools compose under the same rules; else admin only, no context
interface BlockOwnerScreenInterface
{
    // The config entry naming the role the owner's screen asks, "site-role-editor" or "site-role-admin"
    public function getBlockRoleKey(string $ownerType): string;

    // The context the owner's block picker is built with ("page", "menu", "menu_navbar"), null for none
    public function getBlockContext(string $ownerType, HasBlocksInterface $owner): ?string;
}
