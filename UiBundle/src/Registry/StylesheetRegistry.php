<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Registry;

use c975L\UiBundle\Contract\BundleStylesheetProviderInterface;

class StylesheetRegistry
{
    private const string APP_ASSETS_PREFIX = 'assets/';

    /** @var BundleStylesheetProviderInterface[] */
    private array $providers = [];

    public function addProvider(BundleStylesheetProviderInterface $provider): void
    {
        $this->providers[] = $provider;
    }

    /** @return string[] */
    public function all(): array
    {
        $stylesheets = [];
        foreach ($this->providers as $provider) {
            foreach ($provider->getStylesheets() as $url) {
                if (!in_array($url, $stylesheets, true)) {
                    $stylesheets[] = $url;
                }
            }
        }

        return $stylesheets;
    }

    // Whether a stylesheet path is external (CDN) rather than a local asset, shared by extension and warmer
    public static function isExternal(string $path): bool
    {
        return str_starts_with($path, 'http');
    }

    // Whether it is an app sheet under assets/, concatenated into site.css to save requests; shared by both callers
    public static function isAppAsset(string $path): bool
    {
        return str_starts_with($path, self::APP_ASSETS_PREFIX);
    }

    // Whether the sheet is generated under the build directory, thus versioned by its mtime rather than by an asset manifest
    public static function isGenerated(string $path, string $buildDir): bool
    {
        return str_starts_with($path, $buildDir . '/');
    }

    // The AssetMapper logical path of an app asset, i.e. what asset() resolves in dev - its root being the assets/ directory itself, the prefix registered paths carry is not part of it
    public static function logicalPath(string $path): string
    {
        return self::isAppAsset($path) ? substr($path, \strlen(self::APP_ASSETS_PREFIX)) : $path;
    }
}
