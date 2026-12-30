<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Service;

use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

// Submits urls to IndexNow, which shares them with participating engines; own class so third-party access is a stubbable seam
class IndexNowClient
{
    // The shared endpoint rather than one engine's own: a submission there reaches all of them
    private const string ENDPOINT = 'https://api.indexnow.org/indexnow';

    public function __construct(
        private readonly HttpClientInterface $httpClient,
    ) {
    }

    // Submits up to 10 000 urls of one host, throwing unless 200 or 202 so the caller keeps them for the next run
    public function submit(string $host, string $key, string $keyLocation, array $urls): void
    {
        try {
            $statusCode = $this->httpClient->request('POST', self::ENDPOINT, [
                'headers' => ['Content-Type' => 'application/json; charset=utf-8'],
                'body' => json_encode(['host' => $host, 'key' => $key, 'keyLocation' => $keyLocation, 'urlList' => array_values($urls)], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES),
                'timeout' => 30,
            ])->getStatusCode();
        } catch (TransportExceptionInterface $e) {
            throw new \RuntimeException(sprintf('IndexNow could not be reached: %s', $e->getMessage()), 0, $e);
        }

        if (!in_array($statusCode, [200, 202], true)) {
            throw new \RuntimeException(sprintf('IndexNow answered %d.', $statusCode));
        }
    }
}
