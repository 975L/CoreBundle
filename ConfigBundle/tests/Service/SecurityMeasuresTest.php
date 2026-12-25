<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Service;

use c975L\ConfigBundle\Entity\HealthCheckResult;
use c975L\ConfigBundle\Repository\HealthCheckResultRepository;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ConfigBundle\Service\SecurityMeasures;
use c975L\ConfigBundle\Service\SiteUrlResolver;
use c975L\ConfigBundle\Twig\SecurityMeasureExtension;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SecurityMeasuresTest extends TestCase
{
    /** @param array<string, HealthCheckResult> $results the last row of each kind */
    private function measures(array $results = [], ?string $siteUrl = 'https://example.com'): SecurityMeasures
    {
        $configService = $this->createStub(ConfigServiceInterface::class);
        $configService->method('get')->willReturn($siteUrl);

        $repository = $this->createStub(HealthCheckResultRepository::class);
        $repository->method('findLatestByUrlAndKind')->willReturnCallback(
            static fn (string $url, string $kind): ?HealthCheckResult => 'https://example.com/' === $url ? $results[$kind] ?? null : null
        );
        $repository->method('findLatestByKind')->willReturnCallback(
            static fn (string $kind): array => isset($results[$kind]) ? [$results[$kind]] : []
        );

        return new SecurityMeasures($repository, new SiteUrlResolver($configService));
    }

    private function row(array $details, string $status = HealthCheckResult::STATUS_OK, string $checkedAt = 'now'): HealthCheckResult
    {
        return new HealthCheckResult()->setStatus($status)->setDetails($details)->setCheckedAt(new \DateTime($checkedAt));
    }

    // A page printing these must never state what nothing has recorded
    public function testNothingRecordedIsNothingClaimed(): void
    {
        foreach (['csp', 'backup', 'offsite-backup', 'observatory', 'invented'] as $measure) {
            $this->assertFalse($this->measures()->has($measure), $measure);
        }
        $this->assertFalse($this->measures(siteUrl: null)->has('https'));
        $this->assertFalse($this->measures(siteUrl: 'http://example.com')->has('https'));
        $this->assertFalse($this->measures(siteUrl: null)->has('csp'));
    }

    public function testTheMeasuresSeenInPlaceAreTold(): void
    {
        $measures = $this->measures([
            'security-headers' => $this->row(['headers' => ['content-security-policy' => "default-src 'self'"]]),
            'backup' => $this->row(['offsite' => ['status' => 'ok']]),
        ]);

        $this->assertTrue($measures->has('https'));
        $this->assertTrue($measures->has('csp'));
        $this->assertTrue($measures->has('backup'));
        $this->assertTrue(new SecurityMeasureExtension($measures)->has('offsite-backup'));
    }

    // A backup that failed or stopped being made is not one the site can rely on
    #[DataProvider('backupsNotToRelyOn')]
    public function testABackupFailedOrTooOldIsNotClaimed(string $status, string $checkedAt): void
    {
        $measures = $this->measures(['backup' => $this->row(['offsite' => ['status' => 'ok']], $status, $checkedAt)]);

        $this->assertFalse($measures->has('backup'));
        $this->assertFalse($measures->has('offsite-backup'));
    }

    public static function backupsNotToRelyOn(): iterable
    {
        yield 'failed' => [HealthCheckResult::STATUS_ERROR, 'now'];
        yield 'too old' => [HealthCheckResult::STATUS_OK, '-32 days'];
    }

    public function testAStaleOffsiteCopyIsNotClaimed(): void
    {
        $measures = $this->measures(['backup' => $this->row(['offsite' => ['status' => 'stale']], HealthCheckResult::STATUS_WARNING)]);

        $this->assertTrue($measures->has('backup'));
        $this->assertFalse($measures->has('offsite-backup'));
    }

    public function testTheLastScanIsReadWithItsDateAndReport(): void
    {
        $scan = $this->measures(['observatory' => $this->row(['grade' => 'A', 'scannedAt' => '2026-12-25T08:00:00+00:00'])])->observatory();

        $this->assertSame('A', $scan['grade'] ?? null);
        $this->assertSame('2026-12-25', $scan['scannedAt']->format('Y-m-d'));
        $this->assertSame('https://developer.mozilla.org/en-US/observatory/analyze?host=example.com', $scan['report']);
    }

    public function testAScanWithoutAKnownGradeOrDateIsNoScan(): void
    {
        $this->assertNull($this->measures(['observatory' => $this->row(['error' => 'timeout'])])->observatory());
        $this->assertNull($this->measures(['observatory' => $this->row(['grade' => 'Z', 'scannedAt' => '2026-12-25T08:00:00+00:00'])])->observatory());
        $this->assertNull($this->measures(['observatory' => $this->row(['grade' => 'A'])])->observatory());
    }
}
