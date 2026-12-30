<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Service;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

// The single identity of every health-check request, so runs can be read in access logs and exempted
final class HealthCheck
{
    // User-Agent of every probing client, honest and "Mozilla/5.0 (compatible; ...)" shaped so fewer filters reject it than a library default
    public const string USER_AGENT = 'Mozilla/5.0 (compatible; c975LHealthCheck/1.0; +https://github.com/975L/ConfigBundle)';

    // Whether the request is our probe, from the raw header before the firewall; it is public and bypasses RateLimitListener, accepted deliberately
    public static function isProbe(?string $userAgent): bool
    {
        return null !== $userAgent && str_contains($userAgent, 'c975LHealthCheck');
    }

    // Refuses a 429 as an answer of the site: it comes from the hosting's front proxy limiting the server's own address, and read as an answer it is a missing file, a missing header or a wrong status
    public static function rejectThrottled(int $statusCode): void
    {
        if (Response::HTTP_TOO_MANY_REQUESTS === $statusCode) {
            throw new TooManyRequestsHttpException(message: 'HTTP ' . $statusCode);
        }
    }
}
