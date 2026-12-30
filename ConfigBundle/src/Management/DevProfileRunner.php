<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Management;

use Symfony\Component\DependencyInjection\Attribute\When;

// Dev-only profiling and judging of declared paths, persisting nothing
#[When('dev')]
class DevProfileRunner
{
    public function __construct(
        private readonly iterable $devProfilePathProviders,
        private readonly DevProfileCollector $devProfileCollector,
        private readonly DevProfileAnalyzer $devProfileAnalyzer,
    ) {
    }

    // $onlyPaths may name undeclared paths, empty runs all, returning path, label, metrics and issues
    public function run(array $onlyPaths = []): array
    {
        $paths = $this->collectPaths($onlyPaths);
        if (!$paths) {
            return [];
        }

        // Runs the first path once beforehand so warmup costs do not skew it
        $this->devProfileCollector->collect(reset($paths)['path']);

        $report = [];
        foreach ($paths as $entry) {
            $metrics = $this->devProfileCollector->collect($entry['path'], $entry['label']);
            $report[] = [
                'path' => $entry['path'],
                'label' => $entry['label'],
                'metrics' => $metrics,
                'issues' => $this->devProfileAnalyzer->analyze($metrics),
            ];
        }

        return $report;
    }

    private function collectPaths(array $onlyPaths): array
    {
        $paths = $this->declaredPaths();
        if (!$onlyPaths) {
            return $paths;
        }

        // A path given by hand keeps the label of the provider that declared it, if any, and is profiled anyway if none did
        $selected = [];
        foreach ($onlyPaths as $path) {
            $selected[$path] = $paths[$path] ?? ['path' => $path, 'label' => null];
        }

        return $selected;
    }

    // Every provider's paths, deduplicated: two bundles declaring the same path (a page reachable through both) must not be profiled twice
    private function declaredPaths(): array
    {
        $paths = [];
        foreach ($this->devProfilePathProviders as $provider) {
            foreach ($provider->getPaths() as $entry) {
                $path = $entry['path'] ?? null;
                if ($path && !isset($paths[$path])) {
                    $paths[$path] = ['path' => $path, 'label' => $entry['label'] ?? null];
                }
            }
        }

        return $paths;
    }
}
