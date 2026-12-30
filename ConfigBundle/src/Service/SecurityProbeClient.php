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

// Fetches a url as an anonymous visitor without following redirects, returning status, headers and body start for misconfiguration checks
class SecurityProbeClient
{
    // Enough to recognise what a file or a directory listing is, never enough to hold a page in memory ten times over
    private const int BODY_BYTES = 2048;

    public function __construct(
        private readonly HttpClientInterface $httpClient,
    ) {
    }

    // Returns status, lowercased headers and body; throws only on network failure or 429, a 404 being the proof a path isn't served
    public function probe(string $url): array
    {
        $response = $this->httpClient->request('GET', $url, ['timeout' => 15, 'max_redirects' => 0, 'headers' => ['User-Agent' => HealthCheck::USER_AGENT]]);
        HealthCheck::rejectThrottled($response->getStatusCode());

        $headers = [];
        foreach ($response->getHeaders(false) as $name => $values) {
            $headers[strtolower($name)] = $values;
        }

        return [
            'status' => $response->getStatusCode(),
            'headers' => $headers,
            'body' => substr($response->getContent(false), 0, self::BODY_BYTES),
        ];
    }
}
