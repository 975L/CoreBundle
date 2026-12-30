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
use Symfony\Contracts\HttpClient\ResponseInterface;

// Plain GET of robots.txt and sitemap-site.xml, since both bodies must be inspected (blanket "Disallow: /", well-formed XML)
class SeoFilesClient
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
    ) {
    }

    // @return array{statusCode: int, content: string, lastModified: ?\DateTimeImmutable}
    public function fetch(string $url): array
    {
        $response = $this->httpClient->request('GET', $url, ['timeout' => 15, 'headers' => ['User-Agent' => HealthCheck::USER_AGENT]]);
        HealthCheck::rejectThrottled($response->getStatusCode());

        return [
            'statusCode' => $response->getStatusCode(),
            'content' => $response->getContent(false),
            'lastModified' => $this->readLastModified($response),
        ];
    }

    // File's Last-Modified date, null if absent (served by a controller) or unparsable; strtotime() accepts all three HTTP date formats
    private function readLastModified(ResponseInterface $response): ?\DateTimeImmutable
    {
        $header = $response->getHeaders(false)['last-modified'][0] ?? null;
        if (null === $header) {
            return null;
        }

        $timestamp = strtotime($header);

        return false === $timestamp ? null : new \DateTimeImmutable('@' . $timestamp);
    }
}
