<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Service;

use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;

// Consumes an optional rate limiter: a null factory means no limiter configured. c975LUiBundle prepends "ui_form" itself, so a null only reaches here when a site deliberately took that limiter away
class RateLimiterGuard
{
    // The bucket every caller without an address shares
    public const string NO_IP = 'no-ip';

    public function isAccepted(?RateLimiterFactoryInterface $limiterFactory, string $key): bool
    {
        if (null === $limiterFactory) {
            return true;
        }

        return $limiterFactory->create($key)->consume(1)->isAccepted();
    }

    // Rate limit key: full IPv4 but IPv6 /64, as one subscriber holds countless addresses; no address shares NO_IP
    public static function callerKey(?string $ip): string
    {
        return null === $ip || '' === $ip ? self::NO_IP : IpUtils::anonymize($ip, 0, 8);
    }

    // The same decision, counted per caller rather than per address (see callerKey())
    public function isAcceptedForIp(?RateLimiterFactoryInterface $limiterFactory, ?string $ip): bool
    {
        return $this->isAccepted($limiterFactory, self::callerKey($ip));
    }
}
