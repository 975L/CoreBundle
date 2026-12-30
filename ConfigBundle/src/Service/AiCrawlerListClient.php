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

// Reads the community AI crawler list in its own class, so third-party access is one stubbable seam
class AiCrawlerListClient
{
    // A crawler name as ai.robots.txt writes it, segments joined by a single space or slash ("Kangaroo Bot", "iaskspider/2.0"): a key holding a line break would write its own lines into robots.txt
    public const string USER_AGENT_PATTERN = '/^[A-Za-z0-9._-]+(?:[ \/][A-Za-z0-9._-]+)*$/D';

    public function __construct(
        private readonly HttpClientInterface $httpClient,
    ) {
    }

    // The user agents in the list's order, throwing on anything but readable json so an error page is never taken for an emptied list
    public function fetch(string $url): array
    {
        $response = $this->httpClient->request('GET', $url, ['timeout' => 15]);

        if ($response->getStatusCode() >= 400) {
            throw new \RuntimeException(sprintf('The AI crawler list at "%s" answered %d.', $url, $response->getStatusCode()));
        }

        $agents = json_decode($response->getContent(false), true);

        if (!is_array($agents) || [] === $agents) {
            throw new \RuntimeException(sprintf('The AI crawler list at "%s" is not a readable json object.', $url));
        }

        $userAgents = array_values(array_filter(array_map(
            static fn (mixed $agent): string => is_string($agent) ? trim($agent) : '',
            array_keys($agents)
        ), static fn (string $agent): bool => 1 === preg_match(self::USER_AGENT_PATTERN, $agent)));

        // A json list, numeric keys or non user agent keys leave nothing to compare and are reported as unreadable
        if ([] === $userAgents) {
            throw new \RuntimeException(sprintf('The AI crawler list at "%s" declares no user agent.', $url));
        }

        return $userAgents;
    }
}
