<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Command;

use c975L\ConfigBundle\Command\CheckDeprecationsCommand;
use c975L\ConfigBundle\Service\BundleLocator;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\MakerBundle\Maker\AbstractMaker;
use Symfony\Bundle\MakerBundle\Maker\MakeFunctionalTest;
use Symfony\Bundle\MakerBundle\Maker\MakeTest;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Filesystem\Filesystem;

class CheckDeprecationsCommandTest extends TestCase
{
    private string $projectDir;
    private Filesystem $filesystem;

    protected function setUp(): void
    {
        $this->filesystem = new Filesystem();
        $this->projectDir = sys_get_temp_dir() . '/c975l-check-deprecations-' . uniqid();
        $this->filesystem->mkdir($this->projectDir);
    }

    protected function tearDown(): void
    {
        $this->filesystem->remove($this->projectDir);
    }

    private function writeDeprecationsLog(array $messages, string $env = 'dev'): void
    {
        $lines = [];
        foreach ($messages as $message) {
            $lines[] = sprintf('[2026-07-17T10:00:00+00:00] deprecation.WARNING: %s {"exception":"[object] (...)"}', $message);
        }
        $this->filesystem->mkdir($this->projectDir . '/var/log');
        $this->filesystem->dumpFile($this->projectDir . "/var/log/{$env}.deprecations.log", implode("\n", $lines) . "\n");
    }

    private function createTester(): CommandTester
    {
        return new CommandTester(new CheckDeprecationsCommand(new BundleLocator([]), $this->projectDir, 'dev'));
    }

    public function testExecuteWarnsWhenLogFileIsMissing(): void
    {
        $tester = $this->createTester();
        $tester->execute([]);

        $this->assertSame(Command::SUCCESS, $tester->getStatusCode());
        $this->assertStringContainsString('File not found', $tester->getDisplay());
    }

    public function testExecuteSucceedsWhenLogFileIsEmpty(): void
    {
        $this->writeDeprecationsLog([]);

        $tester = $this->createTester();
        $tester->execute([]);

        $this->assertSame(Command::SUCCESS, $tester->getStatusCode());
        $this->assertStringContainsString('No deprecation found', $tester->getDisplay());
    }

    public function testExecuteReportsExactFqcnMatchAsActionnable(): void
    {
        $this->filesystem->mkdir($this->projectDir . '/src');
        $this->filesystem->dumpFile(
            $this->projectDir . '/src/Foo.php',
            '<?php use App\Deprecated\ThingDoer;'
        );
        $this->writeDeprecationsLog(['Class "App\Deprecated\ThingDoer" is deprecated, use something else instead.']);

        $tester = $this->createTester();
        $tester->execute([]);

        $display = $tester->getDisplay();
        $this->assertStringContainsString('ACTIONABLE', $display);
        $this->assertStringContainsString('app -> src/Foo.php', $display);
        $this->assertStringNotContainsString('To be checked', $display);
    }

    // The case the namespace token exists for: an aliased import never spells the full name out, so only the namespace and the short name are there to be found - separately
    public function testExecuteReportsAliasedImportAsPossibleHit(): void
    {
        $this->filesystem->mkdir($this->projectDir . '/src');
        $this->filesystem->dumpFile(
            $this->projectDir . '/src/Foo.php',
            '<?php use App\Deprecated as Alias; new Alias\ThingDoer();'
        );
        $this->writeDeprecationsLog(['Class "App\Deprecated\ThingDoer" is deprecated, use something else instead.']);

        $tester = $this->createTester();
        $tester->execute([]);

        $display = $tester->getDisplay();
        $this->assertStringNotContainsString('ACTIONABLE', $display);
        $this->assertStringContainsString('To be checked', $display);
        $this->assertStringContainsString('app -> src/Foo.php', $display);
    }

    // A sibling class of the same namespace proves nothing about the deprecated one: the namespace alone used to list the file, which is how every maker of a bundle ended up under a deprecation about a maker none of them uses
    public function testExecuteIgnoresNamespaceMatchWhenTheClassNameIsNowhereInTheFile(): void
    {
        $this->filesystem->mkdir($this->projectDir . '/src');
        $this->filesystem->dumpFile(
            $this->projectDir . '/src/Foo.php',
            '<?php use App\Deprecated\UnrelatedSibling;'
        );
        $this->writeDeprecationsLog(['Class "App\Deprecated\ThingDoer" is deprecated, use something else instead.']);

        $tester = $this->createTester();
        $tester->execute([]);

        $display = $tester->getDisplay();
        $this->assertStringNotContainsString('To be checked', $display);
        $this->assertStringContainsString('No actionable deprecation found', $display);
    }

    // Naming the package in a comment, and importing a class of the same namespace, is what a bundle wiring its own makers does - neither says a word about the deprecated maker the message is about
    public function testExecuteIgnoresPackageNameMentionedWithoutTheDeprecatedClass(): void
    {
        $this->filesystem->mkdir($this->projectDir . '/src');
        $this->filesystem->dumpFile(
            $this->projectDir . '/src/Foo.php',
            '<?php // symfony/maker-bundle is dev-only in a consuming app' . "\n" . 'use ' . AbstractMaker::class . ';'
        );
        $this->writeDeprecationsLog(['User Deprecated: Since symfony/maker-bundle 1.29: The "' . MakeFunctionalTest::class . '" class is deprecated, use "' . MakeTest::class . '" instead.']);

        $tester = $this->createTester();
        $tester->execute([]);

        $display = $tester->getDisplay();
        $this->assertStringNotContainsString('To be checked', $display);
        $this->assertStringContainsString('No actionable deprecation found', $display);
    }

    // A message naming the offending template says everything already: cutting two segments out of its path used to hand out "templates/components", or "-header/menu" where a hyphen opens a segment, as package names, and every file writing that directory came back as a possible hit
    public function testExecuteIgnoresPathSegmentsOfAQuotedFileLocation(): void
    {
        $this->filesystem->mkdir($this->projectDir . '/src');
        $this->filesystem->dumpFile(
            $this->projectDir . '/src/Foo.php',
            "<?php return ['template' => 'templates/components/site-header/menu.html.twig'];"
        );
        $this->writeDeprecationsLog(['Since twig/twig 3.12: Character "." should not be escaped in "templates/components/site-header/menu.html.twig" at line 5.']);

        $tester = $this->createTester();
        $tester->execute([]);

        $display = $tester->getDisplay();
        $this->assertStringNotContainsString('To be checked', $display);
        $this->assertStringContainsString('No actionable deprecation found', $display);
    }

    // A deprecated method is written "Foo\Bar::baz()", which the class pattern does not catch: there is no name to corroborate the package token with, so it keeps listing the file as it always did
    public function testExecuteKeepsPossibleHitWhenTheMessageQuotesNoClass(): void
    {
        $this->filesystem->mkdir($this->projectDir . '/src');
        $this->filesystem->dumpFile(
            $this->projectDir . '/src/Foo.php',
            '<?php // Requires symfony/foo-bundle'
        );
        $this->writeDeprecationsLog(['Since symfony/foo-bundle 1.2: The "App\Thing::doSomething()" method is deprecated.']);

        $tester = $this->createTester();
        $tester->execute([]);

        $display = $tester->getDisplay();
        $this->assertStringContainsString('To be checked', $display);
        $this->assertStringContainsString('app -> src/Foo.php', $display);
    }

    public function testExecuteDoesNotReportPossibleHitWhenFileAlreadyHasExactHit(): void
    {
        $this->filesystem->mkdir($this->projectDir . '/src');
        $this->filesystem->dumpFile(
            $this->projectDir . '/src/Foo.php',
            '<?php use App\Deprecated\ThingDoer;'
        );
        $this->writeDeprecationsLog(['Class "App\Deprecated\ThingDoer" is deprecated, use something else instead.']);

        $tester = $this->createTester();
        $tester->execute([]);

        $display = $tester->getDisplay();
        $this->assertStringContainsString('ACTIONABLE', $display);
        $this->assertStringNotContainsString('To be checked', $display);
    }

    // Nothing traces back to app/c975L source - it's surely the sole concern of the third-party package that logged it, so it's dropped from the report entirely instead of just being noted
    public function testExecuteSkipsMessagesWithNoAppOrC975lMatch(): void
    {
        $this->writeDeprecationsLog(['Class "Some\Vendor\Thing" is deprecated, use something else instead.']);

        $tester = $this->createTester();
        $tester->execute([]);

        $display = $tester->getDisplay();
        $this->assertStringNotContainsString('ACTIONABLE', $display);
        $this->assertStringNotContainsString('To be checked', $display);
        $this->assertStringContainsString('No actionable deprecation found', $display);
    }

    public function testExecuteOmitsThirdPartyMessageWhileKeepingActionableOne(): void
    {
        $this->filesystem->mkdir($this->projectDir . '/src');
        $this->filesystem->dumpFile(
            $this->projectDir . '/src/Foo.php',
            '<?php use App\Deprecated\ThingDoer;'
        );
        $this->writeDeprecationsLog([
            'Class "App\Deprecated\ThingDoer" is deprecated, use something else instead.',
            'Class "Some\Vendor\Thing" is deprecated, use something else instead.',
        ]);

        $tester = $this->createTester();
        $tester->execute([]);

        $display = $tester->getDisplay();
        $this->assertStringContainsString('ThingDoer', $display);
        $this->assertStringNotContainsString('Some\Vendor\Thing', $display);
        $this->assertStringContainsString('1 actionable deprecation(s), 1 occurrence(s) in total.', $display);
    }

    public function testExecuteReadsLogFromGivenEnvironmentArgument(): void
    {
        $this->filesystem->mkdir($this->projectDir . '/src');
        $this->filesystem->dumpFile(
            $this->projectDir . '/src/Foo.php',
            '<?php use App\Deprecated\ThingDoer;'
        );
        $this->writeDeprecationsLog(['Class "App\Deprecated\ThingDoer" is deprecated.'], 'test');

        $tester = $this->createTester();
        $tester->execute(['env' => 'test']);

        $this->assertSame(Command::SUCCESS, $tester->getStatusCode());
        $this->assertStringContainsString('1 actionable deprecation(s), 1 occurrence(s) in total.', $tester->getDisplay());
    }
}
