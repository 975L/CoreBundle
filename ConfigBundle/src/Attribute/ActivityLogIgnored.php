<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Attribute;

use Symfony\Component\DependencyInjection\Attribute\Exclude;

// Excludes an entity from the activity log, for machine writes, #[Exclude] since src/ is registered as services
#[Exclude]
#[\Attribute(\Attribute::TARGET_CLASS)]
final class ActivityLogIgnored
{
}
