<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Service;

use Composer\InstalledVersions;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

// Locates the installed c975L bundles on disk, a package being free to ship several, as c975l/core-bundle does
class BundleLocator
{
    private const string NAMESPACE_PREFIX = 'c975L\\';

    private const string VENDOR_PREFIX = 'c975l/';

    /**
     * @param array<string, array{path: string, namespace: string}> $bundlesMetadata
     */
    public function __construct(
        #[Autowire(param: 'kernel.bundles_metadata')]
        private readonly array $bundlesMetadata,
    ) {
    }

    // Directory of each c975L bundle registered in bundles.php, keyed by bundle name; merely installed ones contribute nothing
    /** @return array<string, string> */
    public function directories(): array
    {
        $directories = [];

        foreach ($this->bundlesMetadata as $name => $metadata) {
            if (str_starts_with($metadata['namespace'], self::NAMESPACE_PREFIX)) {
                $directories[$name] = $metadata['path'];
            }
        }

        return $directories;
    }

    // Directory of the c975L bundle a class belongs to by its namespace, null for any other class
    public function directoryForClass(string $class): ?string
    {
        $path = null;
        $matched = '';

        foreach ($this->bundlesMetadata as $metadata) {
            // The longest match wins, two bundles being free to nest their namespaces
            if (
                str_starts_with($metadata['namespace'], self::NAMESPACE_PREFIX)
                && str_starts_with($class, $metadata['namespace'] . '\\')
                && strlen($metadata['namespace']) > strlen($matched)
            ) {
                $path = $metadata['path'];
                $matched = $metadata['namespace'];
            }
        }

        return $path;
    }

    // Directories of the c975L packages installed but not registered, read from Composer, to check before deleting their contribution (see ConfigPruneCommand)
    /** @return list<string> */
    public function unregisteredDirectories(): array
    {
        $registered = array_filter(array_map(realpath(...), array_values($this->directories())));
        $directories = [];

        foreach (InstalledVersions::getInstalledPackages() as $package) {
            if (!str_starts_with($package, self::VENDOR_PREFIX)) {
                continue;
            }

            $installPath = InstalledVersions::getInstallPath($package);
            if (null === $installPath) {
                continue;
            }

            foreach ([$installPath, ...(glob($installPath . '/*', \GLOB_ONLYDIR) ?: [])] as $directory) {
                $directory = realpath($directory);
                if (false !== $directory && !in_array($directory, $registered, true)) {
                    $directories[] = $directory;
                }
            }
        }

        return array_values(array_unique($directories));
    }

    // That subdirectory in each bundle shipping one
    /** @return array<string, string> */
    public function subdirectories(string $name): array
    {
        $directories = [];

        foreach ($this->directories() as $bundle => $directory) {
            if (is_dir($directory . '/' . $name)) {
                $directories[$bundle] = $directory . '/' . $name;
            }
        }

        return $directories;
    }
}
