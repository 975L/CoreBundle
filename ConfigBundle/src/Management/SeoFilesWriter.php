<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Management;

use c975L\ConfigBundle\Service\AiCrawlerListClient;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Twig\Environment;

// Writes static robots.txt, humans.txt and llms.txt so they stay served during maintenance, for any bundle set
class SeoFilesWriter
{
    // Marker telling generated files from hand-written ones, which are backed up
    public const GENERATED_MARKER = 'c975l:seo:files:create';

    // Long enough to say what a page is, short enough to keep llms.txt readable when a site declares hundreds of them
    private const int DESCRIPTION_MAX_LENGTH = 200;

    private readonly string $publicFolder;

    private readonly string $backupFolder;

    private readonly Filesystem $filesystem;

    public function __construct(
        private readonly ConfigServiceInterface $configService,
        private readonly Environment $environment,
        // All SitemapProviderInterface urls, so llms.txt needs no second contract
        private readonly iterable $sitemapProviders,
        #[Autowire(param: 'kernel.project_dir')]
        string $projectDir,
        #[Autowire(param: 'kernel.default_locale')]
        private readonly string $defaultLocale,
    ) {
        $this->publicFolder = $projectDir . '/public';
        $this->backupFolder = $projectDir . '/existingFiles/public';
        $this->filesystem = new Filesystem();
    }

    // Writes every SEO file and returns the names written, so the command and the dashboard shortcut report what landed
    public function write(): array
    {
        $written = [
            $this->dump('robots.txt', $this->robotsContext()),
            $this->dump('humans.txt', $this->humansContext()),
        ];

        // No content, no llms.txt, removing old ones and backing up hand-written ones
        $llmsContext = $this->llmsContext();
        if (null === $llmsContext) {
            $llmsTarget = $this->publicFolder . '/llms.txt';
            $this->backupIfHandwritten($llmsTarget);
            $this->filesystem->remove($llmsTarget);
        } else {
            $written[] = $this->dump('llms.txt', $llmsContext);
        }

        return $written;
    }

    private function dump(string $file, array $context): string
    {
        $target = $this->publicFolder . '/' . $file;
        $this->backupIfHandwritten($target);
        $this->filesystem->dumpFile($target, $this->environment->render('@c975LConfig/seo/' . $file . '.twig', $context));

        return $file;
    }

    // Backs up a hand-written robots.txt to existingFiles/ rather than losing it, refreshing marked ones
    private function backupIfHandwritten(string $target): void
    {
        if (!is_file($target) || str_contains((string) file_get_contents($target), self::GENERATED_MARKER)) {
            return;
        }

        $this->filesystem->mkdir($this->backupFolder);
        $this->filesystem->rename($target, $this->backupFolder . '/' . basename($target) . '.old', true);
    }

    private function robotsContext(): array
    {
        // Product tokens only, as the community list is read: a user agent typed with a line break would write its own lines into robots.txt
        $aiCrawlers = array_values(array_filter(
            $this->stringList($this->configService->get('seo-robots-ai-crawlers')),
            static fn (string $agent): bool => 1 === preg_match(AiCrawlerListClient::USER_AGENT_PATTERN, $agent)
        ));

        return [
            // Private sites drop allow rules, since RFC 9309 ties favour "Allow: /" over "Disallow: /"
            'private' => $this->isPrivate(),
            'disallow' => $this->stringList($this->configService->get('seo-robots-disallow')),
            'blockAi' => (bool) $this->configService->get('seo-robots-block-ai'),
            'aiCrawlers' => $aiCrawlers,
            'answerEngines' => $this->answerEnginesLeftAllowed($aiCrawlers),
            'extra' => $this->text($this->configService->get('seo-robots-extra')),
            'sitemap' => $this->sitemapIndexUrl(),
        ];
    }

    // Names allowed answer engines in robots.txt, minus any a site blocks by hand
    private function answerEnginesLeftAllowed(array $aiCrawlers): array
    {
        return array_values(array_udiff(AiCrawlerListUpdater::ANSWER_ENGINES, $aiCrawlers, 'strcasecmp'));
    }

    private function humansContext(): array
    {
        return [
            'siteName' => $this->text($this->configService->get('site-name')),
            // The person answering for the site, whoever the site chose to name: "site-author" is the credit line, "site-director" the legally required publication director, and a site rarely fills both
            'administrator' => $this->text($this->configService->get('site-author')) ?? $this->text($this->configService->get('site-director')),
            'contact' => $this->text($this->configService->get('site-contact-email')),
            'from' => $this->text($this->configService->get('seo-humans-from')),
            'thanks' => $this->text($this->configService->get('seo-humans-thanks')),
            'language' => $this->languageName(),
            // The date the file was written, which is the only "last update" nobody has to remember to bump - a hand-maintained humans.txt states a date that stops being true the day after it was typed
            'lastUpdate' => date('d/m/Y'),
        ];
    }

    // @return ?array null when there is neither a summary nor a single section to declare
    private function llmsContext(): ?array
    {
        // No llms.txt on private sites, which would contradict robots.txt
        if ($this->isPrivate()) {
            return null;
        }

        $sections = $this->llmsSections();
        $summary = $this->text($this->configService->get('seo-llms-summary'));

        if ([] === $sections && null === $summary) {
            return null;
        }

        return [
            'siteName' => $this->text($this->configService->get('site-name')) ?? $this->text($this->configService->get('site-url')) ?? 'Site',
            'summary' => $summary,
            'sections' => $sections,
        ];
    }

    // One llms.txt section per provider with titled urls, untitled providers adding nothing
    private function llmsSections(): array
    {
        $sections = [];
        foreach ($this->sitemapProviders as $provider) {
            /** @var SitemapProviderInterface $provider */
            $links = [];
            foreach ($provider->getUrls() as $url) {
                $link = $this->link($url);
                if (null !== $link) {
                    $links[] = $link;
                }
            }

            if ([] !== $links) {
                $sections[] = ['title' => $this->sectionTitle($provider->getSitemapName()), 'links' => $links];
            }
        }

        return $sections;
    }

    // One llms.txt line or null, taken as mixed so an incomplete row from a bundle is skipped
    private function link(mixed $url): ?array
    {
        if (!is_array($url)) {
            return null;
        }

        $title = $this->text($url['title'] ?? null);
        $location = $this->text($url['loc'] ?? null);

        if (null === $title || null === $location) {
            return null;
        }

        return ['title' => $title, 'url' => $location, 'description' => $this->description($url['description'] ?? null)];
    }

    // Section heading from the sitemap name, untranslated, overridable via @c975LConfig/seo/llms.txt.twig
    private function sectionTitle(string $name): string
    {
        return ucfirst(str_replace('-', ' ', $name));
    }

    // Declares the sitemap index only when written and not private, to avoid 404 errors or inviting crawlers
    private function sitemapIndexUrl(): ?string
    {
        if ($this->isPrivate()) {
            return null;
        }

        $siteUrl = rtrim((string) $this->configService->get('site-url'), '/');

        return '' !== $siteUrl && is_file($this->publicFolder . '/sitemap-index.xml')
            ? $siteUrl . '/sitemap-index.xml'
            : null;
    }

    // Whether the site is private, so its "Disallow: /" is not reported as a misconfiguration
    private function isPrivate(): bool
    {
        return (bool) $this->configService->get('seo-robots-private');
    }

    // Language of the site as a name rather than the "fr" the kernel holds, guarded since ext-intl is not required by this bundle
    private function languageName(): string
    {
        return class_exists(\Locale::class)
            ? \Locale::getDisplayLanguage($this->defaultLocale, 'en')
            : $this->defaultLocale;
    }

    // Kept to a single line and bounded: what a provider hands over is a page's own summary, written for a meta description and free to hold newlines, where one link is one line in llms.txt
    private function description(mixed $value): ?string
    {
        $description = $this->text(is_string($value) ? preg_replace('/\s+/', ' ', strip_tags($value)) : null);
        if (null === $description || mb_strlen($description) <= self::DESCRIPTION_MAX_LENGTH) {
            return $description;
        }

        return rtrim(mb_substr($description, 0, self::DESCRIPTION_MAX_LENGTH), " \t\n\r,;:.") . '…';
    }

    // Null rather than an empty string, so a template tells "not configured" (line dropped) from a value that is really there
    private function text(mixed $value): ?string
    {
        $value = is_string($value) ? trim($value) : null;

        return '' === $value ? null : $value;
    }

    // A json config is free-form until an admin saves nonsense in it: anything but a non-empty string is dropped rather than written into a file a crawler parses
    private function stringList(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }

        return array_values(array_filter(array_map($this->text(...), $value)));
    }
}
