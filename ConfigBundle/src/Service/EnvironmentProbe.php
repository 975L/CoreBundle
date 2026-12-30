<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Service;

// What the PHP process actually allows, as panels drift from php.ini; SAPI-bound (fpm and cli differ), hence getSapi() travels with the reading
class EnvironmentProbe
{
    // Only ever a binary name here, never a path or an argument - the value reaches a shell, and the one thing that must be impossible is a caller turning a lookup into a command
    private const string BINARY_NAME_PATTERN = '/^[a-z0-9][a-z0-9_-]*$/i';

    // The ini directives worth comparing between two sites: the ones that silently cap what an upload or a long task can do, and whose value is a plain scalar a maintainer can read at a glance
    private const array REPORTED_DIRECTIVES = [
        'memory_limit',
        'max_execution_time',
        'upload_max_filesize',
        'post_max_size',
        'max_input_vars',
    ];

    /** @var array<string, ?string> Memoized per instance: a binary lookup costs a process, and a report asking for the same one twice must not pay it twice */
    private array $binaryVersions = [];

    // The SAPI this reading was taken through, the scope every other reading here is bound to
    public function getSapi(): string
    {
        return \PHP_SAPI;
    }

    // Whether exec() can be called at all. A function listed in disable_functions is undefined as far as function_exists() is concerned, so this covers being disabled and being absent from the build alike
    public function canExec(): bool
    {
        return \function_exists('exec');
    }

    // An external binary's version, or null when absent, silent or exec() is unavailable, as the caller is blocked the same way
    public function getBinaryVersion(string $binary): ?string
    {
        if (\array_key_exists($binary, $this->binaryVersions)) {
            return $this->binaryVersions[$binary];
        }

        return $this->binaryVersions[$binary] = $this->lookUpBinaryVersion($binary);
    }

    public function hasExtension(string $extension): bool
    {
        return \extension_loaded($extension);
    }

    // The ini directives listed above, as they are actually applied.
    /** @return array<string, string> */
    public function getDirectives(): array
    {
        $directives = [];

        foreach (self::REPORTED_DIRECTIVES as $directive) {
            $directives[$directive] = (string) \ini_get($directive);
        }

        return $directives;
    }

    // The reading as a json array of capabilities and limits only, since full disable_functions would reveal attack surface in a payload leaving the site
    /**
     * @param list<string> $binaries   external binaries to look up, by name
     * @param list<string> $extensions php extensions to check for
     *
     * @return array<string, mixed>
     */
    public function describe(array $binaries = [], array $extensions = []): array
    {
        $description = [
            'sapi' => $this->getSapi(),
            'exec' => $this->canExec(),
            'directives' => $this->getDirectives(),
        ];

        foreach ($binaries as $binary) {
            $description['binaries'][$binary] = $this->getBinaryVersion($binary);
        }

        foreach ($extensions as $extension) {
            $description['extensions'][$extension] = $this->hasExtension($extension);
        }

        return $description;
    }

    // Kept apart from getBinaryVersion() so the memoization above holds one plain expression, this being the part that can fail in several ways
    private function lookUpBinaryVersion(string $binary): ?string
    {
        if (!$this->canExec() || 1 !== \preg_match(self::BINARY_NAME_PATTERN, $binary)) {
            return null;
        }

        $output = [];
        $returnVar = 1;

        // Stderr is dropped rather than merged: a binary answering its version on stderr is rarer than one printing a warning there, and a warning read as a version would travel as one
        @\exec(\sprintf('%s --version 2>/dev/null', \escapeshellarg($binary)), $output, $returnVar);

        if (0 !== $returnVar || [] === $output) {
            return null;
        }

        // First line only: most binaries answer one, and the few that print a licence underneath would otherwise carry it into every report
        return \trim((string) $output[0]);
    }
}
