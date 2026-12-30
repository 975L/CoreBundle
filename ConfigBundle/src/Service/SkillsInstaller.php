<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;

// Symlinks bundle agent skills into .claude/skills/, the only place agents read, so they always match the installed version
class SkillsInstaller
{
    private const string SKILLS_DIR = '.claude/skills';

    /**
     * @param array<string, array{path: string, namespace: string}> $bundlesMetadata
     */
    public function __construct(
        #[Autowire(param: 'kernel.bundles_metadata')]
        private readonly array $bundlesMetadata,
        #[Autowire(param: 'kernel.project_dir')]
        private readonly string $projectDir,
    ) {
    }

    // Links every registered bundle's skills into .claude/skills/ and removes dead links, following the agentskills.io layout
    /** @return array{linked: list<string>, skipped: int, kept: list<string>, pruned: list<string>} */
    public function install(bool $dryRun = false): array
    {
        $result = ['linked' => [], 'skipped' => 0, 'kept' => [], 'pruned' => []];
        $skills = $this->shippedSkills();
        $skillsDir = $this->projectDir . '/' . self::SKILLS_DIR;

        if (!$dryRun && $skills && !is_dir($skillsDir)) {
            new Filesystem()->mkdir($skillsDir);
        }

        foreach ($skills as $name => $source) {
            $this->linkSkill($name, $source, $skillsDir, $dryRun, $result);
        }

        $result['pruned'] = $this->pruneDeadLinks($skillsDir, $dryRun);

        return $result;
    }

    // Each skills/<name>/SKILL.md the registered bundles ship, keyed by the name the agent loads it under
    /** @return array<string, string> */
    private function shippedSkills(): array
    {
        $skills = [];

        foreach ($this->bundlesMetadata as $metadata) {
            foreach (glob($metadata['path'] . '/skills/*', \GLOB_ONLYDIR) ?: [] as $directory) {
                if (is_file($directory . '/SKILL.md')) {
                    $skills[basename($directory)] = $directory;
                }
            }
        }

        ksort($skills);

        return $skills;
    }

    // One shipped skill weighed against whatever answers to its name in .claude/skills/ already
    private function linkSkill(string $name, string $source, string $skillsDir, bool $dryRun, array &$result): void
    {
        $target = $skillsDir . '/' . $name;

        // Anything there that is not a link is the site's own skill of that name, and overwriting it would delete work no re-run brings back
        if (file_exists($target) && !is_link($target)) {
            $result['kept'][] = self::SKILLS_DIR . '/' . $name;

            return;
        }

        if (is_link($target) && realpath($target) === realpath($source)) {
            ++$result['skipped'];

            return;
        }

        $result['linked'][] = self::SKILLS_DIR . '/' . $name;

        if ($dryRun) {
            return;
        }

        // Relative, so that the link keeps pointing at the package for a site committing its .claude/ directory, and a stale one is replaced rather than nested inside the directory it points at
        $filesystem = new Filesystem();
        $filesystem->remove($target);
        $filesystem->symlink(rtrim($filesystem->makePathRelative($source, $skillsDir), '/'), $target);
    }

    // Deletes the broken links of skills renamed, withdrawn or uninstalled, so agents are not told of skills that no longer exist
    /** @return list<string> */
    private function pruneDeadLinks(string $skillsDir, bool $dryRun): array
    {
        $pruned = [];

        foreach (glob($skillsDir . '/*') ?: [] as $entry) {
            if (is_link($entry) && !file_exists($entry)) {
                $pruned[] = self::SKILLS_DIR . '/' . basename($entry);

                if (!$dryRun) {
                    unlink($entry);
                }
            }
        }

        return $pruned;
    }
}
