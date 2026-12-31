<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Management;

use c975L\ConfigBundle\Management\OffsiteSynchronizer;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\Filesystem\Filesystem;

class OffsiteSynchronizerTest extends TestCase
{
    private string $projectDir;

    protected function setUp(): void
    {
        $this->projectDir = sys_get_temp_dir() . '/c975l-offsite-sync-test-' . uniqid();
        mkdir($this->projectDir . '/var', 0775, true);
    }

    protected function tearDown(): void
    {
        new Filesystem()->remove($this->projectDir);
    }

    private function createSynchronizer(?string $target): OffsiteSynchronizer
    {
        $configService = $this->createStub(ConfigServiceInterface::class);
        $configService->method('get')->willReturnCallback(
            static fn (string $key) => 'site-backup-offsite-target' === $key ? $target : null
        );

        $bag = $this->createStub(ParameterBagInterface::class);
        $bag->method('get')->willReturn($this->projectDir);

        return new OffsiteSynchronizer($configService, $bag);
    }

    // The mode of every install that has an outside machine pull instead of pushing: nothing is sent, and that is a configuration, not a failure
    public function testAnEmptyTargetIsNotConfigured(): void
    {
        $synchronizer = $this->createSynchronizer('');

        $this->assertFalse($synchronizer->isConfigured());
        $this->assertStringContainsString('not configured', $synchronizer->getUnavailabilityReason());
    }

    // The back office entry reaches a Process, so anything but a plain rclone target is refused to block argument injection
    #[DataProvider('provideInvalidTargets')]
    public function testATargetThatIsNotAPlainRcloneRemoteIsRefused(string $target): void
    {
        $this->assertStringContainsString(
            'not a valid rclone target',
            (string) $this->createSynchronizer($target)->getUnavailabilityReason(),
        );
    }

    public static function provideInvalidTargets(): iterable
    {
        yield 'no remote' => ['/etc/passwd'];
        yield 'option smuggled in' => ['--config=/tmp/evil.conf'];
        yield 'shell metacharacters' => ['remote:path; rm -rf /'];
        yield 'space separated argument' => ['remote:path --delete-during'];
        yield 'command substitution' => ['remote:$(whoami)'];
    }

    // What a working install holds, which must get past the validation and fail - if it fails at all - only on rclone being absent
    public function testAPlainRemoteAndPathPassesValidation(): void
    {
        $reason = $this->createSynchronizer('storagebox:example.com')->getUnavailabilityReason();

        $this->assertTrue(null === $reason || str_contains($reason, 'rclone was not found'));
    }

    // A trailing slash is what anyone types, and would otherwise produce "remote:path//backup" on every sub-path
    public function testATrailingSlashIsDroppedFromTheTarget(): void
    {
        $this->assertSame('storagebox:example.com', $this->createSynchronizer('storagebox:example.com/')->getTarget());
    }

    // Nothing to impose when the install keeps its remotes where rclone looks by default
    public function testNoConfigFileIsPassedWhenTheProjectHasNone(): void
    {
        $this->assertNull($this->createSynchronizer('storagebox:example.com')->getConfigFile());
    }

    // Guards against rclone lacking HOME under a scheduler and reporting an unknown target instead
    public function testTheProjectsOwnConfigFileIsUsedWhenPresent(): void
    {
        touch($this->projectDir . '/rclone.conf');

        $this->assertSame(
            $this->projectDir . '/rclone.conf',
            $this->createSynchronizer('storagebox:example.com')->getConfigFile(),
        );
    }

    // A copy in var/ must not keep working, as backup scripts skip var/ and the locations would diverge silently
    public function testAConfigFileLeftUnderVarIsNotPickedUp(): void
    {
        touch($this->projectDir . '/var/rclone.conf');

        $this->assertNull($this->createSynchronizer('storagebox:example.com')->getConfigFile());
    }

    // A killed rclone writes nothing, and an empty reason in the error mail explains nothing
    #[DataProvider('provideRcloneFailures')]
    public function testAFailureAlwaysCarriesAReason(string $script, string $expected): void
    {
        $rclone = $this->projectDir . '/rclone';
        file_put_contents($rclone, "#!/bin/sh\n" . $script . "\n");
        chmod($rclone, 0755);

        $configService = $this->createStub(ConfigServiceInterface::class);
        $configService->method('get')->willReturn('storagebox:example.com');
        $bag = $this->createStub(ParameterBagInterface::class);
        $bag->method('get')->willReturn($this->projectDir);

        $synchronizer = new class ($configService, $bag, $rclone) extends OffsiteSynchronizer {
            public function __construct(ConfigServiceInterface $configService, ParameterBagInterface $bag, private readonly string $rclone)
            {
                parent::__construct($configService, $bag);
            }

            protected function findRclone(): ?string
            {
                return $this->rclone;
            }
        };

        $result = $synchronizer->sync($this->projectDir . '/var', 'files/var');

        $this->assertFalse($result['ok']);
        $this->assertSame($expected, $result['error']);
    }

    public static function provideRcloneFailures(): iterable
    {
        yield 'silent' => ['exit 143', 'unknown error (exit code 143)'];
        yield 'explained' => ['echo "disk full" >&2; exit 1', 'disk full'];
    }
}
