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

// Optional health check cadence, weekly by default, so bundles never require editing the site schedule
#[Exclude]
#[\Attribute(\Attribute::TARGET_CLASS)]
final class AsHealthCheck
{
    // The cadence the scaffold's cron entries ask for, one entry per value
    public const string FREQUENCY_WEEKLY = 'weekly';
    public const string FREQUENCY_MONTHLY = 'monthly';

    public const array FREQUENCIES = [self::FREQUENCY_WEEKLY, self::FREQUENCY_MONTHLY];

    public function __construct(
        public readonly string $frequency = self::FREQUENCY_WEEKLY,
    ) {
        if (!\in_array($frequency, self::FREQUENCIES, true)) {
            throw new \InvalidArgumentException(sprintf('Invalid health check frequency "%s", expected one of "%s".', $frequency, implode('", "', self::FREQUENCIES)));
        }
    }
}
