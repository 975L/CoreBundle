<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Service;

use Symfony\Contracts\HttpClient\HttpClientInterface;

// Single HEAD request before costly content checks, so undeployed pages aren't reported as raw HTTP errors, shared by all health checks
class UrlStatusChecker
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
    ) {
    }

    public function exists(string $url): bool
    {
        $status = $this->status($url);

        return null !== $status && $status < 400;
    }

    // The url's status code, or null if the request never completed, a 404 and an unanswered host being different verdicts
    public function status(string $url): ?int
    {
        try {
            return $this->httpClient->request('HEAD', $url, [
                'headers' => ['User-Agent' => HealthCheck::USER_AGENT],
                'timeout' => 15,
            ])->getStatusCode();
        } catch (\Throwable) {
            return null;
        }
    }
}
