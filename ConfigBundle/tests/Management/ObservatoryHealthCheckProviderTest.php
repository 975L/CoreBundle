<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Management;

use c975L\ConfigBundle\Entity\HealthCheckResult;
use c975L\ConfigBundle\Management\ObservatoryHealthCheckProvider;
use c975L\ConfigBundle\Repository\HealthCheckResultRepository;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ConfigBundle\Service\ObservatoryClient;
use c975L\ConfigBundle\Service\SiteUrlResolver;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\Translation\TranslatorInterface;

class ObservatoryHealthCheckProviderTest extends TestCase
{
    private function provider(ObservatoryClient $client, ?HealthCheckResult $previous = null, ?string $siteUrl = 'https://example.com'): ObservatoryHealthCheckProvider
    {
        $configService = $this->createStub(ConfigServiceInterface::class);
        $configService->method('get')->willReturn($siteUrl);

        $repository = $this->createStub(HealthCheckResultRepository::class);
        $repository->method('findLatestByUrlAndKind')->willReturn($previous);

        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnArgument(0);

        return new ObservatoryHealthCheckProvider($client, new SiteUrlResolver($configService), $repository, $translator);
    }

    private function graded(string $grade): ObservatoryClient
    {
        $client = $this->createStub(ObservatoryClient::class);
        $client->method('scan')->willReturn($this->scan($grade));

        return $client;
    }

    private function scan(string $grade): array
    {
        return ['grade' => $grade, 'score' => 70, 'testsFailed' => 2, 'scannedAt' => '2026-12-25T08:00:00+00:00'];
    }

    private function previous(string $status, string $grade, string $reference): HealthCheckResult
    {
        return new HealthCheckResult()
            ->setKind(ObservatoryHealthCheckProvider::KIND)
            ->setUrl('https://example.com/')
            ->setStatus($status)
            ->setSummary('summary')
            ->setDetails([...$this->scan($grade), 'reference' => $reference])
            ->setCheckedAt(new \DateTime());
    }

    public function testTheSiteIsScannedOnceByItsHost(): void
    {
        $client = $this->createMock(ObservatoryClient::class);
        $client->expects($this->once())->method('scan')->with('example.com')->willReturn($this->scan('A'));

        $rows = $this->provider($client)->runChecks();

        $this->assertCount(1, $rows);
        $this->assertSame('https://example.com/', $rows[0]['url']);
        $this->assertSame(HealthCheckResult::STATUS_OK, $rows[0]['status']);
        $this->assertSame([...$this->scan('A'), 'reference' => 'A'], $rows[0]['details']);
    }

    public function testNothingIsCheckedWithoutASiteUrl(): void
    {
        $this->assertSame([], $this->provider($this->graded('A'), siteUrl: null)->runChecks());
    }

    // A site under development has no address the service could reach, and none it should be told
    #[DataProvider('unreachableSites')]
    public function testASiteTheServiceCannotReachIsNeverSentToIt(string $siteUrl): void
    {
        $client = $this->createMock(ObservatoryClient::class);
        $client->expects($this->never())->method('scan');

        $this->assertSame(HealthCheckResult::STATUS_SKIPPED, $this->provider($client, siteUrl: $siteUrl)->runChecks()[0]['status']);
    }

    public static function unreachableSites(): iterable
    {
        yield 'http' => ['http://example.com'];
        yield 'local name' => ['https://localhost:8000'];
        yield 'address' => ['https://127.0.0.1:8000'];
    }

    public function testALowGradeIsAWarningWithoutADrop(): void
    {
        $this->assertSame(HealthCheckResult::STATUS_WARNING, $this->provider($this->graded('C+'))->runChecks()[0]['status']);
        $this->assertSame(HealthCheckResult::STATUS_OK, $this->provider($this->graded('B-'))->runChecks()[0]['status']);
    }

    // An error is what the alert is mailed for, and the reference holds until the grade is back
    public function testADropIsAnErrorKeepingTheReference(): void
    {
        $row = $this->provider($this->graded('B+'), $this->previous(HealthCheckResult::STATUS_OK, 'A', 'A'))->runChecks()[0];

        $this->assertSame(HealthCheckResult::STATUS_ERROR, $row['status']);
        $this->assertSame('label.health_check_summary_observatory_dropped', $row['summary']);
        $this->assertSame('B+', $row['details']['grade']);
        $this->assertSame('A', $row['details']['reference']);
    }

    public function testADropStaysAnErrorAsLongAsItLasts(): void
    {
        $row = $this->provider($this->graded('B+'), $this->previous(HealthCheckResult::STATUS_ERROR, 'B+', 'A'))->runChecks()[0];

        $this->assertSame(HealthCheckResult::STATUS_ERROR, $row['status']);
    }

    public function testAnAcknowledgedDropBecomesTheReference(): void
    {
        $previous = $this->previous(HealthCheckResult::STATUS_ERROR, 'B+', 'A')->setAcknowledgedAt(new \DateTimeImmutable());
        $row = $this->provider($this->graded('B+'), $previous)->runChecks()[0];

        $this->assertSame(HealthCheckResult::STATUS_OK, $row['status']);
        $this->assertSame('B+', $row['details']['reference']);
    }

    public function testABetterGradeRaisesTheReference(): void
    {
        $row = $this->provider($this->graded('A+'), $this->previous(HealthCheckResult::STATUS_OK, 'B', 'B'))->runChecks()[0];

        $this->assertSame(HealthCheckResult::STATUS_OK, $row['status']);
        $this->assertSame('A+', $row['details']['reference']);
    }

    // The service being down says nothing of the site: a warning, the last known grade going on with it
    public function testAnOutageIsAWarningCarryingTheLastScanForward(): void
    {
        $client = $this->createStub(ObservatoryClient::class);
        $client->method('scan')->willThrowException(new \RuntimeException('timeout'));

        $first = $this->provider($client)->runChecks()[0];
        $this->assertSame(HealthCheckResult::STATUS_WARNING, $first['status']);
        $this->assertSame(['error' => 'timeout'], $first['details']);

        $row = $this->provider($client, $this->previous(HealthCheckResult::STATUS_ERROR, 'B+', 'A'))->runChecks()[0];
        $this->assertSame(HealthCheckResult::STATUS_WARNING, $row['status']);
        $this->assertSame([...$this->scan('B+'), 'reference' => 'A', 'error' => 'timeout'], $row['details']);
    }
}
