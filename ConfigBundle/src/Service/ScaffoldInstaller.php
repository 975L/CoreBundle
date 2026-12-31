<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Service;

use c975L\UiBundle\Entity\Media;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Intl\Locales;

class ScaffoldInstaller
{
    private const array SCAFFOLD_DIRS = ['src', 'templates', 'tests', 'translations', 'assets'];

    private const string STYLES_DIR = 'assets/styles';

    private const string THEMES_DIR = self::STYLES_DIR . '/themes';

    private const string THEME_PROVIDER = 'src/Service/ThemeStylesheetProvider.php';

    // Hash of each delivered scaffold file, telling customized files from upstream changes; without it, everything counts as customized
    private const string MANIFEST_FILE = '.c975l-scaffold.json';

    // Withdrawn scaffold files, mapped to the hashes of every version delivered; declared by the bundle, as an uninstalled one withdraws nothing
    private const string REMOVED_FILE = 'scaffold/removed.json';

    // Manifest value of a withdrawn file the site made its own and chose to keep (see acknowledge()): no hash, since a hash there reads as "last delivered here", which is what gets a withdrawn file deleted
    private const string KEPT = 'kept';

    public function __construct(
        private readonly BundleLocator $bundleLocator,
        #[Autowire(param: 'kernel.project_dir')]
        private readonly string $projectDir,
        private readonly SiteLocales $siteLocales,
    ) {
    }

    // Copies bundle scaffolds into the app, refreshing untouched files and reporting customized ones ($force overwrites with backup; assets kept)
    public function install(array $paths = [], bool $dryRun = false, bool $force = false): array
    {
        $manifest = $this->readManifest();

        $delivery = $this->deliverScaffold($paths, $dryRun, $force, $manifest);
        $withdrawal = $this->removeWithdrawn($paths, $dryRun, $force, $manifest, $delivery['delivered']);

        if (!$dryRun) {
            $this->writeManifest($manifest);
            $this->ensureGitignored();
        }

        return [
            'copied' => $delivery['copied'],
            'backedUp' => $delivery['backedUp'] + $withdrawal['backedUp'],
            'skipped' => $delivery['skipped'],
            'files' => $delivery['files'],
            'diverged' => $delivery['diverged'],
            'deleted' => $withdrawal['deleted'],
            'obsolete' => $withdrawal['obsolete'],
            'unoffered' => $delivery['unoffered'],
            'unmatched' => array_values(array_diff($paths, [...$delivery['matchedPaths'], ...$withdrawal['matchedPaths']])),
        ];
    }

    // Installs or leaves alone each scaffold file @return array{copied: int, backedUp: int, skipped: int, files: list, diverged, delivered, unoffered: list, matchedPaths}
    private function deliverScaffold(array $paths, bool $dryRun, bool $force, array &$manifest): array
    {
        $result = ['copied' => 0, 'backedUp' => 0, 'skipped' => 0, 'files' => [], 'diverged' => [], 'delivered' => [], 'unoffered' => [], 'matchedPaths' => []];

        foreach ($this->bundleLocator->directories() as $bundleDir) {
            foreach (self::SCAFFOLD_DIRS as $dir) {
                $scaffoldDir = $bundleDir . '/scaffold/' . $dir;
                if (!is_dir($scaffoldDir)) {
                    continue;
                }

                foreach (new Finder()->files()->in($scaffoldDir) as $file) {
                    $relativePath = $dir . '/' . $file->getRelativePathname();

                    // Recorded before the $paths filter and whatever this file's fate is: what remove() must not delete is what some bundle still ships, which a run narrowed to another path doesn't stop being true of
                    $result['delivered'][$relativePath] = true;

                    // Kept whatever the file's fate is (copied, backed up, or already identical): the path did name something, which is all the caller needs to tell a real no-op from a typo
                    $matched = $this->matchedBy($paths, $relativePath);
                    if (null === $matched) {
                        continue;
                    }
                    $result['matchedPaths'] = array_merge($result['matchedPaths'], $matched);

                    if ('translations' === $dir && !$this->isOffered($file)) {
                        $this->removeUnoffered($relativePath, $dryRun, $manifest, $result);

                        continue;
                    }

                    $this->deliverFile($file, $relativePath, $dir, $dryRun, $force, $manifest, $result);
                }
            }
        }

        return $result;
    }

    // Whether the site offers the language of a catalogue, English standing in for a default language the bundle does not ship
    private function isOffered(\SplFileInfo $file): bool
    {
        // "validators.fr.xlf": a name carrying no known language belongs to every site
        if (1 !== preg_match('/^(.+)\.([^.]+)\.([^.]+)$/', $file->getFilename(), $parts) || !Locales::exists($parts[2])) {
            return true;
        }

        [, $domain, $locale, $extension] = $parts;
        if (\in_array($locale, $this->readLocales($this->siteLocales->all()), true)) {
            return true;
        }

        return 'en' === $locale && !array_any(
            $this->readLocales([$this->siteLocales->getDefaultLocale()]),
            static fn (string $default): bool => is_file($file->getPath() . '/' . $domain . '.' . $default . '.' . $extension)
        );
    }

    // The languages with the parent the translator reads for each: "pt" for "pt_BR", "no" for "nb" and "nn"
    /**
     * @param list<string> $locales
     *
     * @return list<string>
     */
    private function readLocales(array $locales): array
    {
        $parents = array_map(static function (string $locale): string {
            $language = explode('_', $locale)[0];

            return \in_array($language, ['nb', 'nn'], true) ? 'no' : $language;
        }, $locales);

        return array_values(array_unique([...$locales, ...$parents]));
    }

    // Takes back a delivered catalogue, the manifest alone being trusted: one the site wrote or completed stays, even under --force
    private function removeUnoffered(string $relativePath, bool $dryRun, array &$manifest, array &$result): void
    {
        $target = $this->projectDir . '/' . $relativePath;
        $exists = is_file($target);
        if ($exists && hash_file('sha256', $target) !== ($manifest[$relativePath] ?? null)) {
            return;
        }

        if ($exists) {
            $result['unoffered'][] = $relativePath;
        }

        if ($dryRun) {
            return;
        }

        if ($exists) {
            unlink($target);
        }
        unset($manifest[$relativePath]);
    }

    // One scaffolded file weighed against what the app already holds there
    private function deliverFile(\SplFileInfo $file, string $relativePath, string $dir, bool $dryRun, bool $force, array &$manifest, array &$result): void
    {
        $target = $this->projectDir . '/' . $relativePath;
        $sourceHash = hash_file('sha256', $file->getPathname());

        if (is_file($target)) {
            $verdict = $this->weighExisting($target, $relativePath, $dir, $sourceHash, $force, $manifest);

            if ('skip' === $verdict) {
                ++$result['skipped'];

                return;
            }

            // Counted nowhere: a customized file is not up to date, and there is nothing new in it to report either
            if ('kept' === $verdict) {
                return;
            }

            if ('diverged' === $verdict) {
                $result['diverged'][$relativePath] = $this->relativeToProject($file->getPathname());

                return;
            }

            // Only what the site wrote is worth keeping: a file still identical to what was delivered is reproducible from the bundle it came from, so refreshing it needs no backup
            if ('backup' === $verdict) {
                if (!$dryRun) {
                    $this->backup($relativePath, $target);
                }
                ++$result['backedUp'];
            }
        }

        if (!$dryRun) {
            if (!is_dir(\dirname($target))) {
                mkdir(\dirname($target), 0775, true);
            }
            copy($file->getPathname(), $target);

            // A dry run records nothing, else a file holding the old version would later pass for the site's work and never be refreshed
            $manifest[$relativePath] = $sourceHash;
        }

        ++$result['copied'];
        $result['files'][] = $relativePath;
    }

    // What to do with a file the app already holds: leave it alone, refuse to touch it, back it up first, or simply overwrite it
    private function weighExisting(string $target, string $relativePath, string $dir, string $sourceHash, bool $force, array &$manifest): string
    {
        // 'assets' belongs to the app after the first install, never backed up or overwritten once it exists
        if ('assets' === $dir) {
            return 'skip';
        }

        $targetHash = hash_file('sha256', $target);
        if ($targetHash === $sourceHash) {
            // Records the hash on the way past, so a site predating the manifest stops being seen as having customized every file it never touched
            $manifest[$relativePath] = $sourceHash;

            return 'skip';
        }

        $customized = $targetHash !== ($manifest[$relativePath] ?? null);
        if (!$customized) {
            return 'overwrite';
        }

        if ($force) {
            return 'backup';
        }

        // Site's work on a scaffold unchanged since the recorded base (delivered or acknowledged): nothing to carry over or report
        return ($manifest[$relativePath] ?? null) === $sourceHash ? 'kept' : 'diverged';
    }

    // Deletes files bundles declare withdrawn unless the app made them its own @return array{deleted: list, obsolete: array, backedUp: int, matchedPaths}
    private function removeWithdrawn(array $paths, bool $dryRun, bool $force, array &$manifest, array $delivered): array
    {
        $result = ['deleted' => [], 'obsolete' => [], 'backedUp' => 0, 'matchedPaths' => []];

        foreach ($this->bundleLocator->directories() as $bundle => $bundleDir) {
            foreach ($this->readRemoved($bundleDir) as $relativePath => $hashes) {
                // A path another bundle (or this one, from another directory) still ships was moved, not withdrawn - it has just been delivered above
                if (isset($delivered[$relativePath])) {
                    continue;
                }

                $matched = $this->matchedBy($paths, $relativePath);
                if (null === $matched) {
                    continue;
                }
                $result['matchedPaths'] = array_merge($result['matchedPaths'], $matched);

                $this->withdrawFile($relativePath, $hashes, $bundle, $dryRun, $force, $manifest, $result);
            }
        }

        return $result;
    }

    // One withdrawn file: gone if the app never touched it, kept and reported otherwise
    private function withdrawFile(string $relativePath, mixed $hashes, string $bundle, bool $dryRun, bool $force, array &$manifest, array &$result): void
    {
        $target = $this->projectDir . '/' . $relativePath;
        if (!is_file($target)) {
            unset($manifest[$relativePath]);

            return;
        }

        // Kept on purpose after a report, nothing more to say about it - only --force still takes it away
        if (self::KEPT === ($manifest[$relativePath] ?? null) && !$force) {
            return;
        }

        // Either the manifest or the declared hashes will do; only the latter covers files withdrawn before the manifest existed
        $targetHash = hash_file('sha256', $target);
        $pristine = \in_array($targetHash, (array) $hashes, true) || $targetHash === ($manifest[$relativePath] ?? null);

        if (!$pristine && !$force) {
            $result['obsolete'][$relativePath] = $bundle;

            return;
        }

        if (!$dryRun) {
            // Same rule as an overwrite: what the site wrote is moved to existingFiles/ rather than lost, what it never touched is simply gone
            $pristine ? unlink($target) : $this->backup($relativePath, $target);
        }

        if (!$pristine) {
            ++$result['backedUp'];
        }

        unset($manifest[$relativePath]);
        $result['deleted'][] = $relativePath;
    }

    // The paths of a narrowed run this file answers to, or null when the run names paths and this is not one of them - an empty list meaning the run covers everything
    private function matchedBy(array $paths, string $relativePath): ?array
    {
        if (!$paths) {
            return [];
        }

        $matched = array_filter($paths, static fn (string $path): bool => self::matches($relativePath, $path));

        return $matched ?: null;
    }

    // The paths one bundle declares as withdrawn, each mapped to the hashes of the versions it delivered - a bundle shipping no such file simply withdraws nothing
    private function readRemoved(string $bundleDir): array
    {
        $file = $bundleDir . '/' . self::REMOVED_FILE;
        if (!is_file($file)) {
            return [];
        }

        $removed = json_decode((string) file_get_contents($file), true);

        return is_array($removed) ? $removed : [];
    }

    // Records that the site keeps its own version: the current source becomes the recorded base, a customized withdrawn file is marked as kept, and no file is touched
    /** @return array{files: list<string>, unmatched: list<string>} */
    public function acknowledge(array $paths = []): array
    {
        $manifest = $this->readManifest();
        $delivery = $this->deliverScaffold($paths, true, false, $manifest);
        $diverged = $delivery['diverged'];

        foreach ($diverged as $relativePath => $source) {
            $manifest[$relativePath] = (string) hash_file('sha256', $this->absolutePath($source));
        }

        // Probed on a copy: the dry run still forgets the entries of the files it would delete, and those must keep theirs
        $probe = $manifest;
        $withdrawal = $this->removeWithdrawn($paths, true, false, $probe, $delivery['delivered']);
        foreach (array_keys($withdrawal['obsolete']) as $relativePath) {
            $manifest[$relativePath] = self::KEPT;
        }

        $this->writeManifest($manifest);

        return [
            'files' => [...array_keys($diverged), ...array_keys($withdrawal['obsolete'])],
            'unmatched' => array_values(array_diff($paths, [...$delivery['matchedPaths'], ...$withdrawal['matchedPaths']])),
        ];
    }

    // What was last delivered per scaffold file, the only witness of a customized file's origin as divergence leaves the hash (see ScaffoldDiffer)
    public function manifest(): array
    {
        return $this->readManifest();
    }

    private function readManifest(): array
    {
        $file = $this->projectDir . '/' . self::MANIFEST_FILE;
        if (!is_file($file)) {
            return [];
        }

        $manifest = json_decode((string) file_get_contents($file), true);

        return is_array($manifest) ? $manifest : [];
    }

    // Sorted, so the file a site commits only changes when a hash really did
    private function writeManifest(array $manifest): void
    {
        ksort($manifest);

        file_put_contents(
            $this->projectDir . '/' . self::MANIFEST_FILE,
            json_encode($manifest, \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES) . "\n"
        );
    }

    // Reverses relativeToProject(): a symlinked path-repository source outside the project came back absolute and must not be prefixed again
    private function absolutePath(string $source): string
    {
        return str_starts_with($source, '/') ? $source : $this->projectDir . '/' . $source;
    }

    // The scaffold source sits under vendor/, where an absolute path is noise in a message the developer has to read
    private function relativeToProject(string $path): string
    {
        return str_starts_with($path, $this->projectDir . '/')
            ? substr($path, \strlen($this->projectDir) + 1)
            : $path;
    }

    // A file is in scope when the path is the file itself or a directory it sits under - 'src/Scheduler' must not match 'src/SchedulerOther/...', hence the separator
    private static function matches(string $relativePath, string $path): bool
    {
        $path = trim($path, '/');

        return $relativePath === $path || str_starts_with($relativePath, $path . '/');
    }

    // Never edits app.css or app.js, only warns of manual stylesheet imports the provider now covers, which in app.js would break under the CSP
    public function themeImportReminder(): ?string
    {
        $stylesheets = [
            ...glob($this->projectDir . '/' . self::THEMES_DIR . '/*.css') ?: [],
            ...glob($this->projectDir . '/' . self::STYLES_DIR . '/*.css') ?: [],
        ];
        if (!$stylesheets) {
            return null;
        }

        // Warns about a theme imported by hand from app.js or app.css, which the provider already registers; paths are relative to the importing file
        $stale = [];
        foreach (['assets/app.js' => 'assets/', 'assets/styles/app.css' => 'assets/styles/'] as $wiring => $base) {
            $path = $this->projectDir . '/' . $wiring;
            if (!is_file($path)) {
                continue;
            }

            $content = (string) file_get_contents($path);
            foreach ($stylesheets as $stylesheet) {
                $name = substr($stylesheet, \strlen($this->projectDir . '/' . $base));

                // A sheet never imports itself, and a name only counts as an import when a quote or parenthesis ends it, not in comments or prose
                if ($stylesheet !== $path && array_any(['"', "'", ')'], static fn (string $end): bool => str_contains($content, $name . $end))) {
                    $stale[] = $wiring . ' → ' . $name;
                }
            }
        }

        if (!$stale) {
            return null;
        }

        // Without the provider (--path run or old UiBundle), the advice is to keep the import, as removing it would leave the stylesheet unloaded
        if (!is_file($this->projectDir . '/' . self::THEME_PROVIDER)) {
            return sprintf('Keep the stylesheet import for now (%s): %s is missing, so nothing else loads it - run "c975l:scaffold:install", then remove the import.', implode(', ', $stale), self::THEME_PROVIDER);
        }

        return sprintf('Remove the stylesheet import, it now loads a stylesheet twice and an import from app.js is blocked by the Content-Security-Policy: %s. Check App\Service\ThemeStylesheetProvider lists it first: what it returns is what the compiled bundles/build/site.css holds.', implode(', ', $stale));
    }

    private function backup(string $relativePath, string $target): void
    {
        $backupPath = $this->projectDir . '/existingFiles/' . $relativePath . '.old';
        if (!is_dir(\dirname($backupPath))) {
            mkdir(\dirname($backupPath), 0775, true);
        }
        rename($target, $backupPath);
    }

    private function ensureGitignored(): void
    {
        $gitignore = $this->projectDir . '/.gitignore';
        $content = is_file($gitignore) ? file_get_contents($gitignore) : '';

        $missing = array_values(array_filter(
            $this->gitignoreRules(),
            static fn (string $rule): bool => !str_contains($content, $rule)
        ));

        if ($missing) {
            file_put_contents($gitignore, rtrim($content) . "\n\n" . implode("\n", $missing) . "\n");
        }
    }

    // Runtime-written files (graphics, SEO files, sitemaps, IndexNow key, rclone.conf) stay gitignored so deploys don't wipe or conflict them
    private function gitignoreRules(): array
    {
        $rules = ['existingFiles/', 'public/medias', 'private/medias', 'public/robots.txt', 'public/humans.txt', 'public/llms.txt', 'public/sitemap*', 'public/indexnow-key.txt', '/rclone.conf'];
        foreach (Media::getSingletonRoles() as $role) {
            $rules[] = 'public/' . $role . '.*';
        }

        return $rules;
    }
}
