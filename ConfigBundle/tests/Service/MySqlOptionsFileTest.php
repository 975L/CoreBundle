<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Service;

use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ConfigBundle\Service\MySqlOptionsFile;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

class MySqlOptionsFileTest extends TestCase
{
    private const string PASSWORD = 'Ab#9x\tq"z';

    // Quoted and escaped, "#" no longer opening a comment nor "\" an escape
    public function testEveryValueIsQuotedAndEscaped(): void
    {
        $this->assertSame(
            "[client]\nhost=\"db.example.test\"\nuser=\"site\"\npassword=\"Ab#9x\\\\tq\\\"z\"\n",
            MySqlOptionsFile::content('db.example.test', 'site', self::PASSWORD),
        );
    }

    // A line break would let a value write an option of its own
    public function testAValueHoldingALineBreakIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        MySqlOptionsFile::content("db.example.test\"\nplugin-dir=/tmp", 'site', self::PASSWORD);
    }

    // A refused credential stops before any file is created
    public function testARefusedCredentialLeavesNoFileBehind(): void
    {
        $configService = $this->createStub(ConfigServiceInterface::class);
        $configService->method('get')->willReturn("site\nplugin-dir=/tmp");
        $prefix = 'refused_' . bin2hex(random_bytes(4)) . '_';

        try {
            MySqlOptionsFile::write($configService, $prefix);
            $this->fail('The credential should have been refused.');
        } catch (\InvalidArgumentException) {
            $this->assertSame([], glob(sys_get_temp_dir() . '/' . $prefix . '*'));
        }
    }

    // The client's own parser reads the password back exactly as stored, the only proof that counts
    public function testTheClientReadsThePasswordBackUnchanged(): void
    {
        if (null === new ExecutableFinder()->find('my_print_defaults')) {
            $this->markTestSkipped('my_print_defaults is not available');
        }

        $configService = $this->createStub(ConfigServiceInterface::class);
        $configService->method('get')->willReturnCallback(static fn (string $key): string => 'site-backup-db-password' === $key ? self::PASSWORD : 'site');
        $path = MySqlOptionsFile::write($configService, 'options_test_');

        try {
            $process = new Process(['my_print_defaults', '--defaults-file=' . $path, 'client']);
            $process->mustRun();

            // MySQL's client masks the password unless asked with --show, MariaDB's prints it as is
            if (str_contains($process->getOutput(), '--password=*****')) {
                $process = new Process(['my_print_defaults', '--show', '--defaults-file=' . $path, 'client']);
                $process->mustRun();
            }

            $this->assertContains('--password=' . self::PASSWORD, explode("\n", trim($process->getOutput())));
            $this->assertSame('0600', substr(\sprintf('%o', fileperms($path)), -4));
        } finally {
            unlink($path);
        }
    }
}
