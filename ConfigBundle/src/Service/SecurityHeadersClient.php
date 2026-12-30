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

// Reads a page's response headers to run securityheaders.com's checks directly; used only by c975l:health-check:run
class SecurityHeadersClient
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
    ) {
    }

    // Lowercased header name => first value, headers only; throws only on network failure or 429, as a 404 still has headers worth checking
    public function fetchHeaders(string $url): array
    {
        $response = $this->httpClient->request('GET', $url, ['timeout' => 30, 'buffer' => false, 'headers' => ['User-Agent' => HealthCheck::USER_AGENT]]);
        HealthCheck::rejectThrottled($response->getStatusCode());

        $headers = [];
        foreach ($response->getHeaders(false) as $name => $values) {
            $headers[strtolower($name)] = $values[0] ?? '';
        }

        return $headers;
    }
}
