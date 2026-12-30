<?php

namespace App\Tests\Deploy;

use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Exception\CommandNotFoundException;

// Checks the deployment workflows' console commands against the installed vendor, as no other tool reads YAML; not run by the bundle's scaffold suite
class DeployWorkflowTest extends KernelTestCase
{
    // Workflow commands must exist, resolved with find() so abbreviations work and ambiguous ones fail
    public function testEveryCommandTheWorkflowsCallIsInstalled(): void
    {
        $workflows = glob(self::projectDir() . '/.github/workflows/*.y*ml') ?: [];
        $application = new Application(self::bootKernel());

        $missing = [];
        foreach ($workflows as $workflow) {
            // Line continuations first, so a command written on the next line is still read next to its "bin/console"
            $contents = preg_replace('#\\\\\s*\R\s*#', ' ', (string) file_get_contents($workflow));

            // Options are skipped over: "bin/console --env=prod cache:clear" names cache:clear, not --env
            preg_match_all('#bin/console\s+(?:--?\S+\s+)*([\w][\w:-]*)#', (string) $contents, $matches);

            foreach (array_unique($matches[1]) as $command) {
                try {
                    $application->find($command);
                } catch (CommandNotFoundException) {
                    $missing[] = basename($workflow) . ': ' . $command;
                }
            }
        }

        $this->assertSame([], $missing, 'Called by a workflow, installed nowhere: the command was either renamed by the bundle that ships it, or belongs to a version composer.lock has not been updated to yet.');
    }

    // Fails on symlinked packages, since tests would cover code the deployment never sees from composer.lock
    public function testNoPackageIsInstalledAsASymlink(): void
    {
        $packages = glob(self::projectDir() . '/vendor/*/*', GLOB_ONLYDIR) ?: [];

        // is_dir() on top of GLOB_ONLYDIR, which several systems treat as a hint only: it keeps the symlinked packages and drops vendor/bin's symlinks to files
        $symlinked = array_filter($packages, static fn (string $path): bool => is_link($path) && is_dir($path));

        $names = array_map(static fn (string $path): string => basename(\dirname($path)) . '/' . basename($path), $symlinked);

        $this->assertSame([], array_values($names), 'Installed as a symlink to a local working copy: run "composer update" on the package named above to take the released version back before pushing.');
    }

    // Reads tests/ from this file rather than kernel.project_dir so the symlink test needs no kernel
    private static function projectDir(): string
    {
        return \dirname(__DIR__, 2);
    }
}
