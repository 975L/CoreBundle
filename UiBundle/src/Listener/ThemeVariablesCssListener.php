<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Listener;

use c975L\ConfigBundle\Entity\Config;
use c975L\ConfigBundle\Repository\ConfigRepository;
use c975L\UiBundle\CacheWarmer\StylesheetCacheWarmer;
use c975L\UiBundle\Service\BuildFileWriter;
use c975L\UiBundle\Twig\FontPreloadExtension;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\DBAL\Exception as DBALException;
use Doctrine\ORM\Event\PostFlushEventArgs;
use Doctrine\ORM\Event\PostPersistEventArgs;
use Doctrine\ORM\Event\PostRemoveEventArgs;
use Doctrine\ORM\Event\PostUpdateEventArgs;
use Doctrine\ORM\Events;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\CacheWarmer\CacheWarmerInterface;
use Symfony\Contracts\Cache\CacheInterface;

// Regenerates theme CSS when a "theme-" Config is flushed, also a CacheWarmer as restored rows fire no event
#[AsDoctrineListener(event: Events::postPersist)]
#[AsDoctrineListener(event: Events::postUpdate)]
#[AsDoctrineListener(event: Events::postRemove)]
#[AsDoctrineListener(event: Events::postFlush)]
class ThemeVariablesCssListener implements CacheWarmerInterface
{
    // CSS values are recognized by slug, not group, as satellite bundles keep their colors in their own group
    private const string CSS_SLUG_PREFIX = 'theme-';

    // Theme configs that are never a CSS value, so must stay out of the compiled :root block
    private const array EXCLUDED_SLUGS = ['theme-mode'];

    // Button ink is derived from each theme colour behind it, not chosen by the admin
    private const array DERIVED_INKS = [
        'theme-color-primary' => [
            'colors' => ['--c975l-button-color', '--c975l-button-link-color'],
            'invert' => '--c975l-button-icon-invert',
        ],
        'theme-color-secondary' => [
            'colors' => ['--c975l-button-secondary-color'],
            'invert' => '--c975l-button-secondary-icon-invert',
        ],
        // Dark ambience palette, published beside the others for SiteBundle's dark block to pick up
        'theme-color-primary-dark-mode' => [
            'colors' => ['--c975l-button-color-dark-mode', '--c975l-button-link-color-dark-mode'],
            'invert' => '--c975l-button-icon-invert-dark-mode',
        ],
        'theme-color-secondary-dark-mode' => [
            'colors' => ['--c975l-button-secondary-color-dark-mode'],
            'invert' => '--c975l-button-secondary-icon-invert-dark-mode',
        ],
    ];

    // What WCAG AA asks of normal text, which a link or a heading painted with --primary on the page background is
    private const float INK_MIN_CONTRAST = 4.5;

    // Where white stops being readable and black starts: the two contrast ratios meet at this relative luminance, so it is the one crossing point rather than a taste
    private const float INK_THRESHOLD = 0.179;

    // Generic fallback per font slug, for when a chosen custom font fails to load at runtime
    private const array FONT_FALLBACKS = [
        'theme-font-family-title' => 'sans-serif',
        'theme-font-family-body' => 'sans-serif',
        'theme-font-family-accent' => 'monospace',
    ];

    // Flag only per event, so the three stylesheets compile once per flush, not ten times per theme save
    private bool $stale = false;

    public function __construct(
        private readonly ConfigRepository $configRepository,
        private readonly StylesheetCacheWarmer $stylesheetCacheWarmer,
        #[Autowire(param: 'kernel.project_dir')]
        private readonly string $projectDir,
        #[Autowire(param: 'c975l_ui.build_dir')]
        private readonly string $buildDir,
        private readonly CacheInterface $cache,
    ) {
    }

    public function postPersist(PostPersistEventArgs $args): void
    {
        $this->markIfThemeConfig($args->getObject());
    }

    public function postUpdate(PostUpdateEventArgs $args): void
    {
        $this->markIfThemeConfig($args->getObject());
    }

    public function postRemove(PostRemoveEventArgs $args): void
    {
        $this->markIfThemeConfig($args->getObject());
    }

    public function postFlush(PostFlushEventArgs $args): void
    {
        if (!$this->stale) {
            return;
        }

        $this->stale = false;
        $this->regenerate();
    }

    public function isOptional(): bool
    {
        return true;
    }

    // Same guard as FontCssListener::warmUp(), for the same reason: "site_config" is no more guaranteed to exist during the cache:clear a composer install runs than "site_font" is
    public function warmUp(string $cacheDir, ?string $buildDir = null): array
    {
        try {
            $this->regenerate();
        } catch (DBALException) {
            return [];
        }

        return [];
    }

    private function markIfThemeConfig(object $entity): void
    {
        if ($entity instanceof Config && str_starts_with($entity->getSlug(), self::CSS_SLUG_PREFIX)) {
            $this->stale = true;
        }
    }

    // Rewrites the whole file from every current theme config, not just the one that changed
    private function regenerate(): void
    {
        // The <head>'s preloads are computed from the same rows, so they go stale at the same moment
        $this->cache->delete(FontPreloadExtension::CACHE_KEY);

        $lines = [];
        $values = [];
        foreach ($this->configRepository->findBySlugPrefix(self::CSS_SLUG_PREFIX) as $config) {
            $values[$config->getSlug()] = $config->getValue();
            $line = $this->variableLine($config);
            if (null !== $line) {
                $lines[] = $line;
            }
        }

        // Appended after the loop, and not in variableLine(): that mapping is mechanical on purpose, and a colour read to write two other properties is exactly the lookup table it exists not to have
        $lines = [...$lines, ...$this->derivedInkLines($values), ...$this->primaryInkLines($values['theme-color-primary'] ?? null, $values['theme-color-background'] ?? null)];

        BuildFileWriter::write($this->projectDir, $this->buildDir, 'site-theme.css', [] === $lines ? '' : ":root {\n" . implode("\n", $lines) . "\n}\n");

        // Rebuilds the concatenated site.css prod actually links, else theme edits wait for the next warmup
        $this->stylesheetCacheWarmer->compileAll();
    }

    // Maps a config row to a ":root" property ("theme-color-primary" to "--c975l-color-primary"), or null
    private function variableLine(Config $config): ?string
    {
        $slug = $config->getSlug();
        $value = $config->getValue();
        if (null === $value || '' === $value || !str_starts_with($slug, self::CSS_SLUG_PREFIX) || in_array($slug, self::EXCLUDED_SLUGS, true)) {
            return null;
        }

        return sprintf('    --c975l-%s: %s;', substr($slug, strlen(self::CSS_SLUG_PREFIX)), $this->withFontFallback($slug, $value));
    }

    // Ink and icon colors per theme colour, as white on a light brand colour was unreadable (1.97:1)
    /**
     * @param array<string, string|null> $values every theme config by its slug
     *
     * @return string[]
     */
    private function derivedInkLines(array $values): array
    {
        $lines = [];
        foreach (self::DERIVED_INKS as $slug => $tokens) {
            $luminance = $this->luminance($values[$slug] ?? null);

            // A colour nothing here reads - hsl(), a named one - keeps the default the stylesheet already carries rather than being guessed at
            if (null === $luminance) {
                continue;
            }

            $onLight = $luminance > self::INK_THRESHOLD;
            foreach ($tokens['colors'] as $name) {
                $lines[] = sprintf('    %s: %s;', $name, $onLight ? '#000' : '#fff');
            }
            $lines[] = sprintf('    %s: %d;', $tokens['invert'], $onLight ? 0 : 1);
        }

        return $lines;
    }

    // Primary darkened to stay readable on the background (--primary-ink), nothing if already readable or unparsed
    /** @return string[] */
    private function primaryInkLines(?string $primary, ?string $background): array
    {
        $channels = $this->rgb($primary);
        if (null === $channels) {
            return [];
        }

        $page = $this->luminance($background) ?? 1.0;

        for ($percent = 0; $percent <= 100; ++$percent) {
            $shade = array_map(static fn (int $channel): int => (int) round($channel * (100 - $percent) / 100), $channels);
            $hex = vsprintf('#%02x%02x%02x', $shade);
            $ink = (float) $this->luminance($hex);
            if ((max($page, $ink) + 0.05) / (min($page, $ink) + 0.05) >= self::INK_MIN_CONTRAST) {
                return 0 === $percent ? [] : [sprintf('    --c975l-color-primary-ink: %s;', $hex)];
            }
        }

        return [];
    }

    // WCAG relative luminance for hex and rgb() only, the forms the colour picker writes, else null
    private function luminance(?string $color): ?float
    {
        $channels = $this->rgb($color);
        if (null === $channels) {
            return null;
        }

        $linear = [];
        foreach ($channels as $channel) {
            $value = $channel / 255;
            $linear[] = $value <= 0.03928 ? $value / 12.92 : ((($value + 0.055) / 1.055) ** 2.4);
        }

        return 0.2126 * $linear[0] + 0.7152 * $linear[1] + 0.0722 * $linear[2];
    }

    /** @return array{int, int, int}|null */
    private function rgb(?string $color): ?array
    {
        $color = strtolower(trim((string) $color));

        if (1 === preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/', $color, $hex)) {
            $value = $hex[1];
            if (3 === strlen($value)) {
                $value = $value[0] . $value[0] . $value[1] . $value[1] . $value[2] . $value[2];
            }

            return [(int) hexdec(substr($value, 0, 2)), (int) hexdec(substr($value, 2, 2)), (int) hexdec(substr($value, 4, 2))];
        }

        if (1 === preg_match('/^rgba?\(\s*(\d{1,3})[\s,]+(\d{1,3})[\s,]+(\d{1,3})/', $color, $parts)) {
            return [min(255, (int) $parts[1]), min(255, (int) $parts[2]), min(255, (int) $parts[3])];
        }

        return null;
    }

    // Quotes a bare font name and adds a generic fallback, as unquoted names with digits are invalid CSS
    private function withFontFallback(string $slug, string $value): string
    {
        $fallback = self::FONT_FALLBACKS[$slug] ?? null;
        if (null === $fallback || str_contains($value, ',') || in_array($value, Config::GENERIC_FONT_FAMILIES, true)) {
            return $value;
        }

        // Strips quotes the admin typed before quoting, else "\"Roboto\"" would match nothing
        $value = trim($value);
        if (strlen($value) >= 2 && $value[0] === $value[strlen($value) - 1] && in_array($value[0], ['"', "'"], true)) {
            $value = substr($value, 1, -1);
        }

        return sprintf('"%s", %s', str_replace(['\\', '"'], ['\\\\', '\\"'], $value), $fallback);
    }
}
