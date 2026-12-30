<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Management;

use c975L\ConfigBundle\Service\ConfigServiceInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Twig\Environment;

// Writes each provider's sitemap and the index, so bundles only supply urls, without SiteBundle
class SitemapWriter
{
    // Applied to an url a provider left incomplete, so a missing key never produces an empty element
    private const string DEFAULT_CHANGEFREQ = 'weekly';
    // On the providers' own 0-10 scale, so 5 ends up as the 0.5 the protocol gets
    private const int DEFAULT_PRIORITY = 5;
    private const int PRIORITY_SCALE = 10;
    // What a <video:video> cannot go without, named as the VideoObject a provider hands over names it
    private const array VIDEO_REQUIRED_FIELDS = ['name', 'description', 'thumbnailUrl', 'embedUrl'];

    private readonly string $sitemapFolder;

    private readonly Filesystem $filesystem;

    // loc => lastmod as the providers declared it (null when they didn't), filled by write() for IndexNowNotifier
    private array $declaredUrls = [];

    public function __construct(
        private readonly ConfigServiceInterface $configService,
        private readonly Environment $environment,
        // Every SitemapProviderInterface implementation, whatever the bundle it comes from - tagged automatically by TaggedInterfacePass, so nothing has to be listed by hand in the app (see services.yaml)
        private readonly iterable $sitemapProviders,
        #[Autowire(param: 'kernel.project_dir')]
        string $projectDir,
    ) {
        $this->sitemapFolder = $projectDir . '/public';
        $this->filesystem = new Filesystem();
    }

    // Creates every contributed sub-sitemap and the index declaring them, and returns the names written
    public function write(): array
    {
        $names = [];
        $lastmods = [];
        $declaredNames = [];
        $this->declaredUrls = [];

        // A site out of search engines (see SeoFilesWriter) declares no url at all, so every file a previous run left goes the way an empty provider's does
        $isPrivate = (bool) $this->configService->get('seo-robots-private');
        foreach ($this->sitemapProviders as $provider) {
            /** @var SitemapProviderInterface $provider */
            $name = $provider->getSitemapName();

            // Two providers sharing a name would overwrite each other's file and declare the same url twice in the index - a naming mistake to fix, not something to silently absorb
            if (in_array($name, $declaredNames, true)) {
                throw new \LogicException(sprintf('The sitemap name "%s" is declared by more than one SitemapProviderInterface, each one must use its own.', $name));
            }
            $declaredNames[] = $name;

            $urls = $isPrivate ? [] : $provider->getUrls();
            $sitemapFile = $this->sitemapFolder . '/sitemap-' . $name . '.xml';

            // A provider with nothing to declare gets no file, and any file from a previous run is removed
            if ([] === $urls) {
                $this->filesystem->remove($sitemapFile);

                continue;
            }

            foreach ($urls as $url) {
                $this->declaredUrls[$url['loc']] = $url['lastmod'] ?? null;
            }

            $normalizedUrls = $this->normalizeUrls($urls);
            $sitemapContent = $this->environment->render('@c975LConfig/sitemaps/sitemap.xml.twig', ['urls' => $normalizedUrls]);
            $this->filesystem->dumpFile($sitemapFile, $sitemapContent);
            $names[] = $name;

            // Read off the urls just written rather than asked of the provider: the index has to date each file from what it actually contains, defaults included
            $lastmods[$name] = $this->latestLastmod($normalizedUrls);
        }

        $this->writeIndex($names, $lastmods);

        return $names;
    }

    // Urls of the last write() before lastmod defaults to today, so IndexNowNotifier detects real changes
    public function getDeclaredUrls(): array
    {
        return $this->declaredUrls;
    }

    // Index of written sitemaps, each dated by its newest url, $lastmods optional
    public function writeIndex(array $names, array $lastmods = []): void
    {
        // Removes the previous index when nothing was written, so it does not point at deleted files
        if ([] === $names) {
            $this->filesystem->remove($this->sitemapFolder . '/sitemap-index.xml');

            return;
        }

        // A sitemap index only accepts absolute urls, so there's nothing to write before "site-url" is configured
        $urlRoot = rtrim((string) $this->configService->get('site-url'), '/');
        if ('' === $urlRoot) {
            return;
        }

        $sitemaps = array_map(fn (string $name): array => [
            'loc' => $urlRoot . '/sitemap-' . $name . '.xml',
            'lastmod' => $lastmods[$name] ?? null,
        ], $names);
        $sitemapIndexContent = $this->environment->render('@c975LConfig/sitemaps/sitemap-index.xml.twig', ['sitemaps' => $sitemaps]);
        $this->filesystem->dumpFile($this->sitemapFolder . '/sitemap-index.xml', $sitemapIndexContent);
    }

    // Newest url lastmod dates the sitemap, else crawlers would skip changed pages
    private function latestLastmod(array $urls): ?string
    {
        $latest = null;
        $latestTime = -1;

        // Compared as timestamps and not as strings: a provider is free to declare a full W3C datetime where another gives a plain date, and the two orders only agree by chance
        foreach ($urls as $url) {
            $time = strtotime((string) $url['lastmod']);
            if (false !== $time && $time > $latestTime) {
                $latest = $url['lastmod'];
                $latestTime = $time;
            }
        }

        return $latest;
    }

    // Fills missing keys and converts 0-10 priority to bounded 0.0-1.0, so sitemaps stay valid
    private function normalizeUrls(array $urls): array
    {
        return array_map(fn (array $url): array => [
            'loc' => $url['loc'],
            'lastmod' => $url['lastmod'] ?? date('Y-m-d'),
            'changefreq' => $url['changefreq'] ?? self::DEFAULT_CHANGEFREQ,
            'priority' => min(1.0, max(0.0, (float) ($url['priority'] ?? self::DEFAULT_PRIORITY) / self::PRIORITY_SCALE)),
            // The other languages of the same page when the provider declares any, the key not even existing on a single-language site (see SitePageSitemapProvider)
            'alternates' => \is_array($url['alternates'] ?? null) ? $url['alternates'] : [],
            'videos' => $this->normalizeVideos($url['videos'] ?? null),
        ], $urls);
    }

    // Videos the page plays as schema.org VideoObjects, only those with the four required fields, as Google rejects an incomplete <video:video> entry
    private function normalizeVideos(mixed $videos): array
    {
        return array_values(array_filter(
            \is_array($videos) ? $videos : [],
            static fn (mixed $video): bool => \is_array($video) && [] === array_filter(
                self::VIDEO_REQUIRED_FIELDS,
                static fn (string $field): bool => '' === (string) ($video[$field] ?? ''),
            ),
        ));
    }
}
