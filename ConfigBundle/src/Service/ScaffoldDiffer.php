<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Service;

use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Process\Process;

// Tells what a customized file's scaffold gained since the site's version and still lacks, so hand-carried changes aren't reported as missing
class ScaffoldDiffer
{
    // The versions of one file the history is walked back through, past which a base older than the site's whole scaffold era is not worth the processes it would cost
    private const int COMMIT_LIMIT = 200;

    public function __construct(
        private readonly ScaffoldInstaller $scaffoldInstaller,
        #[Autowire(param: 'kernel.project_dir')]
        private readonly string $projectDir,
    ) {
    }

    // Diffs each reported file from its delivered base: empty 'upstream' is done, a diff is missing, null means no base ('fallback' has plain diff)
    /** @return array{files: list<array{file: string, source: string, base: ?string, upstream: ?string, fallback: ?string}>, unmatched: list<string>} */
    public function diff(array $paths = [], array $bundleSources = []): array
    {
        $result = $this->scaffoldInstaller->install($paths, true);
        if (!$result['diverged']) {
            return ['files' => [], 'unmatched' => $result['unmatched']];
        }

        $manifest = $this->scaffoldInstaller->manifest();
        $repositories = $this->repositories($bundleSources);

        $files = [];
        foreach ($result['diverged'] as $file => $source) {
            $files[] = $this->weigh($file, $source, $manifest[$file] ?? null, $repositories);
        }

        return ['files' => $files, 'unmatched' => $result['unmatched']];
    }

    // Records the current scaffold as base of customized files so declined reports don't return; 'unmatched' lists paths with no scaffold file
    /** @return array{files: list<string>, unmatched: list<string>} */
    public function acknowledge(array $paths = []): array
    {
        return $this->scaffoldInstaller->acknowledge($paths);
    }

    // A scaffold source resolved outside the project (a Composer "path" repository, symlinked) comes back absolute from ScaffoldInstaller and must not be prefixed a second time
    private function absolutePath(string $source): string
    {
        return str_starts_with($source, '/') ? $source : $this->projectDir . '/' . $source;
    }

    // One divergence, told from its base when one can be recovered and from the two files alone otherwise
    private function weigh(string $file, string $source, ?string $hash, array $repositories): array
    {
        $base = null === $hash ? null : $this->base($file, $source, $hash, $repositories);

        if (null === $base) {
            return ['file' => $file, 'source' => $source, 'base' => null, 'upstream' => null, 'fallback' => OutputFormatter::escape($this->unifiedDiff($this->absolutePath($source), $this->projectDir . '/' . $file))];
        }

        $baseFile = tempnam(sys_get_temp_dir(), 'c975l-scaffold-base-');
        file_put_contents($baseFile, $base['content']);
        $upstream = $this->stillMissing($this->unifiedDiff($baseFile, $this->absolutePath($source)), $this->projectDir . '/' . $file);
        unlink($baseFile);

        return ['file' => $file, 'source' => $source, 'base' => $base['origin'], 'upstream' => OutputFormatter::escape($upstream), 'fallback' => null];
    }

    // Finds the delivered version by hash in the site's history, then the bundles', often the only one as ComposerUpdate.sh commits both at once
    private function base(string $file, string $source, string $hash, array $repositories): ?array
    {
        $found = $this->findBlob($this->projectDir, $file, $hash);
        if (null !== $found) {
            return ['content' => $found['content'], 'origin' => sprintf('this site (%s)', substr($found['commit'], 0, 7))];
        }

        return $this->baseFromBundles($source, $hash, $repositories);
    }

    // Looks for the hash in each clone at the file's path inside its bundle, past "vendor/<vendor>/<package>/"
    private function baseFromBundles(string $source, string $hash, array $repositories): ?array
    {
        if (!str_starts_with($source, 'vendor/')) {
            return null;
        }

        $path = preg_replace('#^vendor/[^/]+/[^/]+/#', '', $source);

        foreach ($repositories as $repository) {
            $found = $this->findBlob($repository, $path, $hash);
            if (null !== $found) {
                return ['content' => $found['content'], 'origin' => sprintf('%s (%s)', basename($repository), substr($found['commit'], 0, 7))];
            }
        }

        return null;
    }

    // Latest version of the path matching the recorded sha256, reading each one since git addresses blobs by sha1
    private function findBlob(string $repository, string $path, string $hash): ?array
    {
        $log = $this->git($repository, ['log', '--format=%H', '--max-count=' . self::COMMIT_LIMIT, '--', $path]);
        if (null === $log) {
            return null;
        }

        foreach (array_filter(explode("\n", trim($log))) as $commit) {
            $content = $this->git($repository, ['show', $commit . ':' . $path]);
            if (null !== $content && hash('sha256', $content) === $hash) {
                return ['commit' => $commit, 'content' => $content];
            }
        }

        return null;
    }

    // The git repositories to search, each given directory being either a clone itself or a directory holding several
    private function repositories(array $bundleSources): array
    {
        $repositories = [];

        foreach ($bundleSources as $source) {
            foreach ([$source, ...(glob(rtrim($source, '/') . '/*', \GLOB_ONLYDIR) ?: [])] as $directory) {
                if (is_dir($directory . '/.git')) {
                    $repositories[] = $directory;
                }
            }
        }

        return array_values(array_unique($repositories));
    }

    // Scaffold gains minus hunks already carried by hand, judged line by line, so answered reports don't come back on every update
    private function stillMissing(string $diff, string $target): string
    {
        if ('' === $diff || !is_file($target)) {
            return $diff;
        }

        $local = array_map(trim(...), explode("\n", (string) file_get_contents($target)));

        $kept = [];
        foreach (preg_split('/^(?=@@ )/m', $diff, -1, \PREG_SPLIT_NO_EMPTY) ?: [] as $hunk) {
            if ($this->answered($hunk, $local)) {
                continue;
            }

            $kept[] = $hunk;
        }

        return implode('', $kept);
    }

    // Whether this site holds what the hunk carries - a blank line is no evidence of anything, and neither is a hunk whose every line is accounted for
    private function answered(string $hunk, array $local): bool
    {
        foreach (explode("\n", $hunk) as $line) {
            $content = trim(substr($line, 1));
            if ('' === $content) {
                continue;
            }

            if (
                (str_starts_with($line, '+') && !\in_array($content, $local, true))
                || (str_starts_with($line, '-') && \in_array($content, $local, true))
            ) {
                return false;
            }
        }

        return true;
    }

    // Only the hunks: the header git writes names two files by their path on disk, one of them a temporary one, where the caller is already showing which file this is about
    private function unifiedDiff(string $left, string $right): string
    {
        $process = new Process(['git', 'diff', '--no-index', '--no-color', '--', $left, $right]);
        $process->run();

        $output = $process->getOutput();
        $hunk = strpos($output, "\n@@");

        return false === $hunk ? '' : substr($output, $hunk + 1);
    }

    // Null rather than an exception whatever went wrong: git missing, a directory that is no repository, a path it never held - each simply means this history cannot answer, and the next one is asked
    private function git(string $repository, array $arguments): ?string
    {
        $process = new Process(['git', ...$arguments], $repository);
        $process->run();

        return $process->isSuccessful() ? $process->getOutput() : null;
    }
}
