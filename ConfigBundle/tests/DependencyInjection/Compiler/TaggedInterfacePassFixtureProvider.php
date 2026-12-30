<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\DependencyInjection\Compiler;

use c975L\ConfigBundle\Management\AlertProviderInterface;

// AlertProviderInterface fixture for TaggedInterfacePassTest, in its own file as apps reflect every bundle class under PSR-4
class TaggedInterfacePassFixtureProvider implements AlertProviderInterface
{
    public function getAlerts(): array
    {
        return [];
    }
}
