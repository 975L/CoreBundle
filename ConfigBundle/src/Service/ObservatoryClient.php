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

use function Symfony\Component\Clock\now;

// Asks Mozilla's HTTP Observatory for the security grade of a host, by its public API. Used by ObservatoryHealthCheckProvider, only ever from the c975l:health-check:run command
class ObservatoryClient
{
    // From the worst to the best, the order a drop is read in
    public const array GRADES = ['F', 'D-', 'D', 'D+', 'C-', 'C', 'C+', 'B-', 'B', 'B+', 'A-', 'A', 'A+'];

    private const string SCAN_URL = 'https://observatory-api.mdn.mozilla.net/api/v2/scan';

    private const string REPORT_URL = 'https://developer.mozilla.org/en-US/observatory/analyze?host=';

    public function __construct(
        private readonly HttpClientInterface $httpClient,
    ) {
    }

    // One call, the scan and its result at once - throws on a network failure, a 429 or an answer holding no known grade, the grade and the date being printed on a public page
    /** @return array{grade: string, score: int, testsFailed: int, scannedAt: string} */
    public function scan(string $host): array
    {
        $response = $this->httpClient->request('POST', self::SCAN_URL, [
            'query' => ['host' => $host],
            'timeout' => 60,
            'headers' => ['User-Agent' => HealthCheck::USER_AGENT],
        ]);
        HealthCheck::rejectThrottled($response->getStatusCode());

        $data = $response->toArray(false);
        $grade = $data['grade'] ?? null;
        if (!\in_array($grade, self::GRADES, true)) {
            throw new \RuntimeException($this->errorOf($data, $response->getStatusCode()));
        }

        return [
            'grade' => $grade,
            'score' => (int) ($data['score'] ?? 0),
            'testsFailed' => (int) ($data['tests_failed'] ?? 0),
            'scannedAt' => $this->dateOf($data['scanned_at'] ?? null),
        ];
    }

    // The public report of a host, built here rather than read from the answer: it ends up as a link on the site
    public static function reportUrl(string $host): string
    {
        return self::REPORT_URL . rawurlencode($host);
    }

    // What the service says went wrong, its status code when it says nothing
    /** @param array<array-key, mixed> $data */
    private function errorOf(array $data, int $statusCode): string
    {
        $message = $data['message'] ?? $data['error'] ?? null;

        return \is_string($message) && '' !== $message ? $message : 'HTTP ' . $statusCode;
    }

    // The date of the scan, now when it is missing or cannot be read
    private function dateOf(mixed $scannedAt): string
    {
        $date = \is_string($scannedAt) ? date_create_immutable($scannedAt) : false;

        return ($date ?: now())->format(\DateTimeInterface::ATOM);
    }
}
