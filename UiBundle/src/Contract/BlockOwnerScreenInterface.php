<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Contract;

// What a BlockOwnerResolverInterface tells of the screen its owners' blocks are composed on, for the blocks to be composed elsewhere (the MCP tools) under the same rules: the role that screen asks and the context its block picker offers; a resolver not implementing it has its owners composed by an administrator, in no context
interface BlockOwnerScreenInterface
{
    // The config entry naming the role the owner's screen asks, "site-role-editor" or "site-role-admin"
    public function getBlockRoleKey(string $ownerType): string;

    // The context the owner's block picker is built with ("page", "menu", "menu_navbar"), null for none
    public function getBlockContext(string $ownerType, HasBlocksInterface $owner): ?string;
}
