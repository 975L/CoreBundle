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
use Symfony\Component\Finder\Finder;

// Finds third-party packages imported bare by c975L bundle JS, for check-importmap, as a missing entry breaks the whole module in the browser only
class ImportmapSpecifierLocator
{
    public function __construct(
        private readonly BundleLocator $bundleLocator,
        #[Autowire(param: 'kernel.project_dir')]
        private readonly string $projectDir,
    ) {
    }

    // Bare specifiers imported across c975L bundle assets; relative ones are skipped as AssetMapper resolves them itself
    public function findBareSpecifiers(): array
    {
        $directories = array_values($this->bundleLocator->subdirectories('assets'));
        if ([] === $directories) {
            return [];
        }

        $specifiers = [];
        foreach (new Finder()->files()->in($directories)->name('*.js') as $file) {
            foreach ($this->extractSpecifiers((string) $file->getContents()) as $specifier) {
                $specifiers[] = $specifier;
            }
        }

        $specifiers = array_values(array_unique($specifiers));
        sort($specifiers);

        return $specifiers;
    }

    // Resolves a bare specifier via the package's assets/package.json (UX convention), null otherwise so the caller reports it
    public function resolvePath(string $specifier): ?string
    {
        foreach (glob($this->projectDir . '/vendor/*/*/assets/package.json') ?: [] as $file) {
            $package = json_decode((string) file_get_contents($file), true);

            if (!is_array($package) || ($package['name'] ?? null) !== $specifier) {
                continue;
            }

            $main = $package['main'] ?? null;
            if (!is_string($main) || '' === $main) {
                continue;
            }

            return './' . ltrim(str_replace($this->projectDir . '/', '', dirname($file)), '/') . '/' . $main;
        }

        return null;
    }

    // Matches the four static import/export forms used; dynamic import() is excluded, resolved at call time so it can't break the module
    private function extractSpecifiers(string $contents): array
    {
        preg_match_all(
            '#^\s*(?:import|export)\s+(?:[^\'"]*?\bfrom\s+)?[\'"]([^\'"]+)[\'"]#m',
            $contents,
            $matches
        );

        return array_filter(
            $matches[1],
            static fn (string $specifier): bool => !str_starts_with($specifier, '.') && !str_starts_with($specifier, '/')
        );
    }
}
