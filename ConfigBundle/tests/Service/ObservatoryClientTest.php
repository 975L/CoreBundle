<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Service;

use c975L\ConfigBundle\Service\ObservatoryClient;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

class ObservatoryClientTest extends TestCase
{
    use ClockSensitiveTrait;

    private function client(array $answer, int $statusCode = 200): ObservatoryClient
    {
        return new ObservatoryClient(new MockHttpClient(new MockResponse((string) json_encode($answer), ['http_code' => $statusCode])));
    }

    public function testTheScanIsAskedInOneSingleCall(): void
    {
        $calls = [];
        $client = new ObservatoryClient(new MockHttpClient(static function (string $method, string $url) use (&$calls): MockResponse {
            $calls[] = $method . ' ' . $url;

            return new MockResponse('{"details_url":"https://elsewhere.example","error":null,"grade":"B+","score":80,"scanned_at":"2026-12-25T08:00:00.000Z","tests_failed":1}');
        }));

        $this->assertSame(
            ['grade' => 'B+', 'score' => 80, 'testsFailed' => 1, 'scannedAt' => '2026-12-25T08:00:00+00:00'],
            $client->scan('example.com'),
        );
        $this->assertSame(['POST https://observatory-api.mdn.mozilla.net/api/v2/scan?host=example.com'], $calls);
    }

    // The grade is printed on a public page: only one the service is known to give goes through
    public function testAnUnknownGradeIsRefused(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageIsOrContains('HTTP 200');

        $this->client(['grade' => '<b>A</b>'])->scan('example.com');
    }

    public function testTheReasonTheServiceGivesIsKept(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageIsOrContains('Invalid hostname');

        $this->client(['error' => 'invalid-hostname', 'message' => 'Invalid hostname'], 422)->scan('example.com');
    }

    public function testARateLimitIsNotReadAsAnAnswer(): void
    {
        $this->expectException(TooManyRequestsHttpException::class);

        $this->client(['grade' => 'A'], 429)->scan('example.com');
    }

    public function testAnUnreadableDateFallsBackOnNow(): void
    {
        self::mockTime('2026-12-25 10:00:00 UTC');

        $this->assertSame('2026-12-25T10:00:00+00:00', $this->client(['grade' => 'A', 'scanned_at' => 'soon'])->scan('example.com')['scannedAt']);
    }

    public function testTheReportAddressIsBuiltFromTheHost(): void
    {
        $this->assertSame('https://developer.mozilla.org/en-US/observatory/analyze?host=example.com', ObservatoryClient::reportUrl('example.com'));
    }
}
