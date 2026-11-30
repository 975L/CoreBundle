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

    // The key a caller is counted on. An IPv4 address is scarce enough to stand for whoever holds it, an IPv6 one not at all: the smallest block handed to a subscriber holds more addresses than a limit could ever count, so one more address out of it would open a fresh bucket at no cost. So an IPv6 address is counted by its /64 and an IPv4 one whole - anonymize()'s two byte counts, none masked for v4 and the lower eight for v6, which also keeps an IPv4-mapped address the v4 it really is. A request with no client address at all (a misconfigured proxy, a kernel driven from the command line) shares the one NO_IP bucket rather than going unlimited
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
