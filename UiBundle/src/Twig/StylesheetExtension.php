<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Twig;

use c975L\UiBundle\Registry\StylesheetRegistry;
use Symfony\Component\Asset\Packages;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Attribute\AsTwigFunction;

class StylesheetExtension
{
    public function __construct(
        private readonly StylesheetRegistry $registry,
        private readonly Packages $packages,
        private readonly RequestStack $requestStack,
        #[Autowire(param: 'kernel.debug')]
        private readonly bool $debug,
        #[Autowire(param: 'kernel.project_dir')]
        private readonly string $projectDir,
        #[Autowire(param: 'c975l_ui.build_dir')]
        private readonly string $buildDir,
    ) {
    }

    /** @return string[] */
    #[AsTwigFunction('bundle_stylesheets')]
    public function getBundleStylesheets(): array
    {
        $request = $this->requestStack->getCurrentRequest();
        $baseUrl = $request ? $request->getSchemeAndHttpHost() : '';

        // Dev links each bundle stylesheet; prod links the StylesheetCacheWarmer file plus external URLs, falling back per bundle if it is not yet built
        $compiledPath = $this->buildDir . '/site.css';
        $compiledMtime = $this->debug ? false : @filemtime($this->projectDir . '/public/' . $compiledPath);
        if (false !== $compiledMtime) {
            $externals = array_filter($this->registry->all(), StylesheetRegistry::isExternal(...));

            return [
                $this->addCacheBustingParam($baseUrl . $this->packages->getUrl($compiledPath), $compiledMtime),
                ...array_values($externals),
            ];
        }

        return array_map(fn (string $path) => $this->resolve($path, $baseUrl), $this->registry->all());
    }

    // Turns a registered stylesheet path into the URL linked in the page
    private function resolve(string $path, string $baseUrl): string
    {
        if (StylesheetRegistry::isExternal($path)) {
            return $path;
        }

        // An app's own sheet under assets/ is served by AssetMapper, whose root is that directory: the prefix the registered path carries is not part of its logical path
        $url = $baseUrl . $this->packages->getUrl(StylesheetRegistry::logicalPath($path));

        // Generated sheets have no AssetMapper hash, so mtime busts browser caches, else back-office theme changes stay invisible until a hard reload
        $mtime = StylesheetRegistry::isGenerated($path, $this->buildDir) ? @filemtime($this->projectDir . '/public/' . $path) : false;

        return false !== $mtime ? $this->addCacheBustingParam($url, $mtime) : $url;
    }

    // Generated stylesheets are versioned by their mtime, as no asset manifest knows when they change
    private function addCacheBustingParam(string $url, int $mtime): string
    {
        $separator = str_contains($url, '?') ? '&' : '?';

        return $url . $separator . 'v=' . $mtime;
    }
}
