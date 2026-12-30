<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\CacheWarmer;

use c975L\UiBundle\Registry\StylesheetManagementRegistry;
use c975L\UiBundle\Registry\StylesheetRegistry;
use Symfony\Component\AssetMapper\AssetMapperInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\CacheWarmer\CacheWarmerInterface;

class StylesheetCacheWarmer implements CacheWarmerInterface
{
    public function __construct(
        private readonly StylesheetRegistry $stylesheetRegistry,
        private readonly StylesheetManagementRegistry $stylesheetManagementRegistry,
        #[Autowire(param: 'kernel.project_dir')]
        private readonly string $projectDir,
        #[Autowire(param: 'c975l_ui.build_dir')]
        private readonly string $buildDir,
        // Optional so an app running without AssetMapper still gets a compiled sheet: only the url() of its own assets/ files then stay as written (see resolveAssetPath)
        private readonly ?AssetMapperInterface $assetMapper = null,
    ) {
    }

    public function isOptional(): bool
    {
        return true;
    }

    public function warmUp(string $cacheDir, ?string $buildDir = null): array
    {
        $this->compileAll();

        return [];
    }

    // Rebuilds site.css/admin.css from registered stylesheets, public so theme changes can trigger it at runtime
    public function compileAll(): void
    {
        $buildPath = $this->projectDir . '/public/' . $this->buildDir;
        if (!is_dir($buildPath) && !@mkdir($buildPath, 0775, true) && !is_dir($buildPath)) {
            throw new \RuntimeException(sprintf('Unable to create the "%s" directory.', $buildPath));
        }

        $this->write($buildPath . '/site.css', $this->compile($this->stylesheetRegistry->all()));
        $this->write($buildPath . '/admin.css', $this->compile($this->stylesheetManagementRegistry->all()));
    }

    // Atomic temp file and rename() avoids serving truncated CSS; throws on I/O errors so cache:warmup fails loudly
    private function write(string $path, string $content): void
    {
        $tmpPath = $path . '.' . uniqid('', true) . '.tmp';
        if (false === @file_put_contents($tmpPath, $content) || !@rename($tmpPath, $path)) {
            throw new \RuntimeException(sprintf('Unable to write "%s".', $path));
        }
    }

    // Concatenates the content of every local stylesheet, skipping absolute URLs (CDN resources like cookieconsent.min.css), which stay served as separate <link> tags
    private function compile(array $stylesheets): string
    {
        $imports = [];
        $content = [];
        foreach ($stylesheets as $stylesheet) {
            if (StylesheetRegistry::isExternal($stylesheet)) {
                continue;
            }

            // Generated stylesheets may not exist on fresh installs; app sheets under assets/ are read from the project root
            $path = StylesheetRegistry::isAppAsset($stylesheet)
                ? $this->projectDir . '/' . $stylesheet
                : $this->projectDir . '/public/' . $stylesheet;
            if (is_file($path)) {
                $css = self::stripComments(self::stripByteOrderMark((string) file_get_contents($path)));
                $content[] = $this->rewriteUrls($this->extractImports($css, $stylesheet, $imports), $stylesheet);
            }
        }

        // Every collected @import goes first: the spec requires them before any other rule, so those of a sheet concatenated after the first one would be invalid where they stand and dropped
        return implode("\n", array_merge($imports, $content));
    }

    // Collects a sheet's @import rules for the head of the compiled file, resolving their relative paths as for url()
    private function extractImports(string $css, string $stylesheet, array &$imports): string
    {
        return preg_replace_callback(
            '#@import\s+(?:url\(\s*(["\']?)(?<url>[^"\')]+)\1\s*\)|(["\'])(?<quoted>[^"\']+)\3)(?<media>[^;]*);#i',
            function (array $matches) use ($stylesheet, &$imports): string {
                // Both groups are always set, one of the two alternatives having matched: the empty one is the branch that did not
                $url = '' !== $matches['url'] ? $matches['url'] : $matches['quoted'];
                $statement = sprintf('@import url("%s")%s;', $this->resolveAssetPath($url, $stylesheet) ?? $url, rtrim($matches['media']));
                if (!in_array($statement, $imports, true)) {
                    $imports[] = $statement;
                }

                return '';
            },
            $css
        ) ?? $css;
    }

    // Rewrites a sheet's relative url() for the compiled file's own location
    private function rewriteUrls(string $css, string $stylesheet): string
    {
        return preg_replace_callback(
            '#\burl\(\s*(["\']?)([^"\')]+)\1\s*\)#i',
            function (array $matches) use ($stylesheet): string {
                $resolved = $this->resolveAssetPath(trim($matches[2]), $stylesheet);

                return null === $resolved ? $matches[0] : sprintf('url("%s")', $resolved);
            },
            $css
        ) ?? $css;
    }

    // Rewrites a reference for concatenation: app assets via AssetMapper, public ones from root, others null and untouched
    private function resolveAssetPath(string $url, string $stylesheet): ?string
    {
        if ('' === $url || str_starts_with($url, '/') || str_starts_with($url, '#') || 1 === preg_match('#^[a-z][a-z0-9+.-]*:#i', $url)) {
            return null;
        }

        // A query string or a fragment (a font's "#iefix", a sprite id) is no part of the file to look up, but has to survive the rewrite
        $length = strcspn($url, '?#');
        $suffix = substr($url, $length);
        $directory = \dirname(StylesheetRegistry::logicalPath($stylesheet));
        $path = self::normalizePath(('.' === $directory ? '' : $directory . '/') . substr($url, 0, $length));
        if (null === $path) {
            return null;
        }

        if (!StylesheetRegistry::isAppAsset($stylesheet)) {
            return '/' . $path . $suffix;
        }

        $publicPath = $this->assetMapper?->getPublicPath($path);

        return null === $publicPath ? null : $publicPath . $suffix;
    }

    // Collapses the "." and ".." segments of a path, null when it climbs above its root
    private static function normalizePath(string $path): ?string
    {
        $segments = [];
        foreach (explode('/', $path) as $segment) {
            if ('' === $segment || '.' === $segment) {
                continue;
            }

            if ('..' === $segment) {
                if ([] === $segments) {
                    return null;
                }

                array_pop($segments);

                continue;
            }

            $segments[] = $segment;
        }

        return [] === $segments ? null : implode('/', $segments);
    }

    // Strips UTF-8 BOMs, which mid-file break the following rule, as once lost UiBundle's whole token @layer
    private static function stripByteOrderMark(string $css): string
    {
        return str_starts_with($css, "\u{FEFF}") ? substr($css, 3) : $css;
    }

    // Drops the comments, about a quarter of the bytes sent, except the "/*!" ones that must survive minification
    private static function stripComments(string $css): string
    {
        // The callback filters matched comments, since excluding "/*!" in the pattern would swallow minified code
        return preg_replace_callback(
            '#/\*.*?\*/#s',
            static fn (array $matches): string => str_starts_with($matches[0], '/*!') ? $matches[0] : '',
            $css
        ) ?? $css;
    }
}
