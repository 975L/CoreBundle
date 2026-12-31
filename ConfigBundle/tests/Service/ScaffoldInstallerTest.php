<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Service;

use c975L\ConfigBundle\Service\BundleLocator;
use c975L\ConfigBundle\Service\ScaffoldInstaller;
use c975L\ConfigBundle\Service\SiteLocales;
use c975L\UiBundle\Entity\Media;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ScaffoldInstallerTest extends TestCase
{
    private string $projectDir;

    protected function setUp(): void
    {
        $this->projectDir = sys_get_temp_dir() . '/c975l-scaffold-installer-test-' . uniqid();
        mkdir($this->projectDir, 0775, true);
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->projectDir);
    }

    // Recursively deletes a directory tree (no external dependency needed for this test-only cleanup)
    private function removeDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }

        foreach (scandir($dir) as $entry) {
            if ('.' === $entry || '..' === $entry) {
                continue;
            }

            $path = $dir . '/' . $entry;
            is_dir($path) ? $this->removeDirectory($path) : unlink($path);
        }

        rmdir($dir);
    }

    // The counts alone, the lists install() also returns being asserted on their own where they matter (Finder gives no guaranteed order)
    private function counts(array $result): array
    {
        unset($result['files'], $result['unmatched'], $result['diverged'], $result['deleted'], $result['obsolete'], $result['unoffered']);

        return $result;
    }

    // Marks the target as being exactly what the scaffold last delivered, which is how install() tells an untouched file from a customized one
    private function recordAsDelivered(string $relativePath, string $content): void
    {
        file_put_contents(
            $this->projectDir . '/.c975l-scaffold.json',
            json_encode([$relativePath => hash('sha256', $content)])
        );
    }

    // An installer for a site offering these languages, its default one alone when none is declared
    private function installer(array $enabledLocales = [], string $defaultLocale = 'fr'): ScaffoldInstaller
    {
        return new ScaffoldInstaller($this->bundleLocator(), $this->projectDir, new SiteLocales($enabledLocales, $defaultLocale));
    }

    // The languages of the "validators" catalogue the project holds, sorted
    private function validatorsLocales(): array
    {
        return array_map(
            static fn (string $file): string => explode('.', basename($file))[1],
            glob($this->projectDir . '/translations/validators.*.xlf') ?: []
        );
    }

    // The bundles the fabricated vendor/c975l/* directories stand for, as the kernel would report them
    private function bundleLocator(): BundleLocator
    {
        $metadata = [];
        foreach (glob($this->projectDir . '/vendor/c975l/*', \GLOB_ONLYDIR) ?: [] as $directory) {
            $metadata[basename($directory)] = ['path' => $directory, 'namespace' => 'c975L\\Test'];
        }

        return new BundleLocator($metadata);
    }

    // Fabricates vendor/c975l/<bundleName>/scaffold/{src,templates} with the given file => content map
    private function addScaffoldBundle(string $bundleName, array $files): void
    {
        foreach ($files as $relativePath => $content) {
            $target = $this->projectDir . '/vendor/c975l/' . $bundleName . '/scaffold/' . $relativePath;
            if (!is_dir(\dirname($target))) {
                mkdir(\dirname($target), 0775, true);
            }
            file_put_contents($target, $content);
        }
    }

    // Declares, on the bundle's side, the scaffold files it no longer ships, with the hashes of the versions it once delivered
    private function addRemovedDeclaration(string $bundleName, array $removed): void
    {
        $target = $this->projectDir . '/vendor/c975l/' . $bundleName . '/scaffold/removed.json';
        if (!is_dir(\dirname($target))) {
            mkdir(\dirname($target), 0775, true);
        }

        file_put_contents($target, json_encode(array_map(
            static fn (array $contents): array => array_map(static fn (string $content): string => hash('sha256', $content), $contents),
            $removed
        )));
    }

    // Writes a file the site is supposed to already have, scaffolded or written by itself
    private function addProjectFile(string $relativePath, string $content): void
    {
        $target = $this->projectDir . '/' . $relativePath;
        if (!is_dir(\dirname($target))) {
            mkdir(\dirname($target), 0775, true);
        }

        file_put_contents($target, $content);
    }

    // The scaffolded class the reminder checks for before advising the import's removal
    private function addThemeProvider(): void
    {
        mkdir($this->projectDir . '/src/Service', 0775, true);
        file_put_contents($this->projectDir . '/src/Service/ThemeStylesheetProvider.php', '<?php');
    }

    // A brand-new project with no pre-existing files: every scaffold file is copied, nothing backed up
    public function testInstallCopiesEveryScaffoldFileWhenNoneExistYet(): void
    {
        $this->addScaffoldBundle('config-bundle', [
            'src/Controller/FooController.php' => 'foo',
            'templates/foo.html.twig' => 'bar',
        ]);
        $installer = $this->installer();

        $result = $installer->install();

        $this->assertSame(['copied' => 2, 'backedUp' => 0, 'skipped' => 0], $this->counts($result));
        $this->assertFileExists($this->projectDir . '/src/Controller/FooController.php');
        $this->assertSame('foo', file_get_contents($this->projectDir . '/src/Controller/FooController.php'));
        $this->assertFileExists($this->projectDir . '/templates/foo.html.twig');
    }

    // --force is what takes a customized file anyway, and it still never erases: the site's own version goes to existingFiles/ first
    public function testForceBacksUpTheCustomizedFileInsteadOfErasingIt(): void
    {
        $this->addScaffoldBundle('site-bundle', ['src/Kernel.php' => 'new-content']);
        mkdir($this->projectDir . '/src', 0775, true);
        file_put_contents($this->projectDir . '/src/Kernel.php', 'original-content');
        $installer = $this->installer();

        $result = $installer->install([], false, true);

        $this->assertSame(['copied' => 1, 'backedUp' => 1, 'skipped' => 0], $this->counts($result));
        $this->assertSame([], $result['diverged']);
        $this->assertSame('new-content', file_get_contents($this->projectDir . '/src/Kernel.php'));
        $this->assertSame('original-content', file_get_contents($this->projectDir . '/existingFiles/src/Kernel.php.old'));
    }

    // The whole point: a file the site wrote itself is never overwritten on the way to a new scaffold version, it's reported so its author can carry the change over
    public function testInstallLeavesACustomizedFileAloneAndReportsIt(): void
    {
        $this->addScaffoldBundle('site-bundle', ['templates/security/login.html.twig' => 'new-scaffold']);
        mkdir($this->projectDir . '/templates/security', 0775, true);
        file_put_contents($this->projectDir . '/templates/security/login.html.twig', 'my-own-console');
        $this->recordAsDelivered('templates/security/login.html.twig', 'what-was-delivered');
        $installer = $this->installer();

        $result = $installer->install();

        $this->assertSame(['copied' => 0, 'backedUp' => 0, 'skipped' => 0], $this->counts($result));
        $this->assertSame(
            ['templates/security/login.html.twig' => 'vendor/c975l/site-bundle/scaffold/templates/security/login.html.twig'],
            $result['diverged']
        );
        $this->assertSame('my-own-console', file_get_contents($this->projectDir . '/templates/security/login.html.twig'));
        $this->assertDirectoryDoesNotExist($this->projectDir . '/existingFiles');
    }

    // A redesigned template whose scaffold base is unchanged has nothing to report, though --force still takes it
    public function testInstallStaysSilentOnACustomizedFileTheScaffoldHasNotMovedFrom(): void
    {
        $this->addScaffoldBundle('site-bundle', ['templates/security/login.html.twig' => 'recorded-base']);
        $this->addProjectFile('templates/security/login.html.twig', 'my-own-console');
        $this->recordAsDelivered('templates/security/login.html.twig', 'recorded-base');
        $installer = $this->installer();

        $result = $installer->install();

        $this->assertSame(['copied' => 0, 'backedUp' => 0, 'skipped' => 0], $this->counts($result));
        $this->assertSame([], $result['diverged']);
        $this->assertSame('my-own-console', file_get_contents($this->projectDir . '/templates/security/login.html.twig'));
        $this->assertSame(['copied' => 1, 'backedUp' => 1, 'skipped' => 0], $this->counts($installer->install([], false, true)));
    }

    // What acknowledge() records is a base like any other: install() stops reporting the file, until the scaffold changes anew
    public function testInstallStaysSilentOnAnAcknowledgedFileUntilTheScaffoldChangesAnew(): void
    {
        $this->addScaffoldBundle('site-bundle', ['src/Foo.php' => 'upstream']);
        $this->addProjectFile('src/Foo.php', 'mine');
        $this->recordAsDelivered('src/Foo.php', 'what-was-delivered');
        $installer = $this->installer();

        $installer->acknowledge();

        $this->assertSame([], $installer->install()['diverged']);
        file_put_contents($this->projectDir . '/vendor/c975l/site-bundle/scaffold/src/Foo.php', 'upstream-again');
        $this->assertSame(['src/Foo.php'], array_keys($installer->install()['diverged']));
        $this->assertSame('mine', file_get_contents($this->projectDir . '/src/Foo.php'));
    }

    // Still bit-for-bit what was delivered means the site never touched it and only the scaffold moved on: refreshed in place, and no backup of a file the bundle can reproduce
    public function testInstallSilentlyRefreshesAnUntouchedFileTheScaffoldHasMovedOn(): void
    {
        $this->addScaffoldBundle('site-bundle', ['src/Kernel.php' => 'new-scaffold']);
        mkdir($this->projectDir . '/src', 0775, true);
        file_put_contents($this->projectDir . '/src/Kernel.php', 'as-delivered');
        $this->recordAsDelivered('src/Kernel.php', 'as-delivered');
        $installer = $this->installer();

        $result = $installer->install();

        $this->assertSame(['copied' => 1, 'backedUp' => 0, 'skipped' => 0], $this->counts($result));
        $this->assertSame([], $result['diverged']);
        $this->assertSame('new-scaffold', file_get_contents($this->projectDir . '/src/Kernel.php'));
        $this->assertDirectoryDoesNotExist($this->projectDir . '/existingFiles');
    }

    // Files identical to the source are recorded on the way, so sites predating the manifest aren't seen as customized
    public function testInstallAdoptsAnUpToDateFileIntoTheManifest(): void
    {
        $this->addScaffoldBundle('site-bundle', ['src/Kernel.php' => 'same-content']);
        mkdir($this->projectDir . '/src', 0775, true);
        file_put_contents($this->projectDir . '/src/Kernel.php', 'same-content');

        $this->installer()->install();

        $manifest = json_decode((string) file_get_contents($this->projectDir . '/.c975l-scaffold.json'), true);
        $this->assertSame(hash('sha256', 'same-content'), $manifest['src/Kernel.php']);
    }

    // What was copied is recorded, which is what makes the next run able to tell it apart from something the site went on to edit
    public function testInstallRecordsWhatItDelivered(): void
    {
        $this->addScaffoldBundle('site-bundle', ['src/Kernel.php' => 'delivered-now']);

        $this->installer()->install();

        $manifest = json_decode((string) file_get_contents($this->projectDir . '/.c975l-scaffold.json'), true);
        $this->assertSame(hash('sha256', 'delivered-now'), $manifest['src/Kernel.php']);
    }

    // acknowledge() dry-runs the scaffold; a file merely behind must keep its real base, or it would read as customized
    public function testAcknowledgeLeavesTheBaseOfAFileItDidNotWriteAlone(): void
    {
        $this->addScaffoldBundle('site-bundle', ['src/Kernel.php' => 'new-scaffold', 'src/Foo.php' => 'upstream']);
        mkdir($this->projectDir . '/src', 0775, true);
        file_put_contents($this->projectDir . '/src/Kernel.php', 'as-delivered');
        file_put_contents($this->projectDir . '/src/Foo.php', 'mine');
        $this->recordAsDelivered('src/Kernel.php', 'as-delivered');

        $this->installer()->acknowledge();

        $manifest = json_decode((string) file_get_contents($this->projectDir . '/.c975l-scaffold.json'), true);
        $this->assertSame(hash('sha256', 'as-delivered'), $manifest['src/Kernel.php']);
        $this->assertSame('as-delivered', file_get_contents($this->projectDir . '/src/Kernel.php'));
    }

    // A --path naming nothing wrote nothing, which the caller has no other way of telling from a site with nothing customized
    public function testAcknowledgeReportsAPathMatchingNoScaffoldFile(): void
    {
        $this->addScaffoldBundle('site-bundle', ['src/Kernel.php' => 'scaffold']);

        $result = $this->installer()->acknowledge(['scaffold/src']);

        $this->assertSame([], $result['files']);
        $this->assertSame(['scaffold/src'], $result['unmatched']);
    }

    // Scaffold files from several installed bundles are all merged into the project
    public function testInstallMergesScaffoldFilesFromEveryInstalledBundle(): void
    {
        $this->addScaffoldBundle('config-bundle', ['templates/a.html.twig' => 'a']);
        $this->addScaffoldBundle('site-bundle', ['templates/b.html.twig' => 'b']);
        $installer = $this->installer();

        $result = $installer->install();

        $this->assertSame(['copied' => 2, 'backedUp' => 0, 'skipped' => 0], $this->counts($result));
        $this->assertFileExists($this->projectDir . '/templates/a.html.twig');
        $this->assertFileExists($this->projectDir . '/templates/b.html.twig');
    }

    // .gitignore gets an existingFiles/ entry appended, but only once even across repeated installs
    public function testInstallAppendsExistingFilesToGitignoreOnlyOnce(): void
    {
        file_put_contents($this->projectDir . '/.gitignore', "vendor/\n");
        $installer = $this->installer();

        $installer->install();
        $installer->install();

        $gitignore = file_get_contents($this->projectDir . '/.gitignore');
        $this->assertSame(1, substr_count($gitignore, 'existingFiles/'));
        $this->assertStringContainsString('vendor/', $gitignore);
    }

    // Back-office written content (uploaded medias, site-wide graphics under their role name) gets ignored too, so a deploy resetting the working tree never wipes what production uploaded
    public function testInstallGitignoresBackOfficeWrittenContent(): void
    {
        $installer = $this->installer();

        $installer->install();

        $gitignore = file_get_contents($this->projectDir . '/.gitignore');
        $this->assertStringContainsString('public/medias', $gitignore);
        $this->assertStringContainsString('private/medias', $gitignore);
        foreach (Media::getSingletonRoles() as $role) {
            $this->assertStringContainsString('public/' . $role . '.*', $gitignore);
        }
    }

    // Rewritten from this environment's own configs on every deployment (see SeoFilesWriter), so a committed copy is a merge conflict waiting to happen
    public function testInstallGitignoresTheGeneratedSeoFiles(): void
    {
        $installer = $this->installer();

        $installer->install();

        $gitignore = file_get_contents($this->projectDir . '/.gitignore');
        foreach (['public/robots.txt', 'public/humans.txt', 'public/llms.txt', 'public/indexnow-key.txt'] as $rule) {
            $this->assertStringContainsString($rule, $gitignore);
        }
    }

    // Regenerated from this environment's own content (see SitemapWriter), and left untracked they are what makes the working-tree intrusion check warn about a site that merely built its sitemaps
    public function testInstallGitignoresTheGeneratedSitemaps(): void
    {
        $installer = $this->installer();

        $installer->install();

        $this->assertStringContainsString('public/sitemap*', file_get_contents($this->projectDir . '/.gitignore'));
    }

    // It holds the credential to the offsite copy, so it is never committed - and it is anchored to the root, the one place OffsiteSynchronizer reads it from
    public function testInstallGitignoresTheRcloneConfiguration(): void
    {
        $installer = $this->installer();

        $installer->install();

        $this->assertStringContainsString('/rclone.conf', file_get_contents($this->projectDir . '/.gitignore'));
    }

    // A rule already present (however the site spelled it) is not appended a second time
    public function testInstallDoesNotDuplicateAlreadyPresentRules(): void
    {
        file_put_contents($this->projectDir . '/.gitignore', "public/medias\npublic/favicon.*\n");
        $installer = $this->installer();

        $installer->install();

        $gitignore = file_get_contents($this->projectDir . '/.gitignore');
        $this->assertSame(1, substr_count($gitignore, 'public/medias'));
        $this->assertSame(1, substr_count($gitignore, 'public/favicon.*'));
    }

    // No c975L bundle registered at all: install() must not error out
    public function testInstallHandlesMissingVendorDirectoryGracefully(): void
    {
        $installer = $this->installer();

        $this->assertSame(['copied' => 0, 'backedUp' => 0, 'skipped' => 0], $this->counts($installer->install()));
    }

    // A target already identical to the scaffold source is left untouched: no backup, no re-copy - re-running install() on an unmodified project must not litter existingFiles/ with no-op backups
    public function testInstallSkipsFileAlreadyIdenticalToScaffoldSource(): void
    {
        $this->addScaffoldBundle('site-bundle', ['src/Kernel.php' => 'same-content']);
        mkdir($this->projectDir . '/src', 0775, true);
        file_put_contents($this->projectDir . '/src/Kernel.php', 'same-content');
        $installer = $this->installer();

        $result = $installer->install();

        $this->assertSame(['copied' => 0, 'backedUp' => 0, 'skipped' => 1], $this->counts($result));
        $this->assertSame('same-content', file_get_contents($this->projectDir . '/src/Kernel.php'));
        $this->assertDirectoryDoesNotExist($this->projectDir . '/existingFiles');
    }

    // Existing "assets" files are never backed up or overwritten, being the app's own editable files
    public function testInstallNeverOverwritesAnExistingAssetsFileEvenWhenContentDiffers(): void
    {
        $this->addScaffoldBundle('site-bundle', ['assets/styles/themes/site.css' => ':root { --radius-btn: 0; }']);
        mkdir($this->projectDir . '/assets/styles/themes', 0775, true);
        file_put_contents($this->projectDir . '/assets/styles/themes/site.css', ':root { --radius-btn: 999px; }');
        $installer = $this->installer();

        $result = $installer->install();

        $this->assertSame(['copied' => 0, 'backedUp' => 0, 'skipped' => 1], $this->counts($result));
        $this->assertSame(':root { --radius-btn: 999px; }', file_get_contents($this->projectDir . '/assets/styles/themes/site.css'));
        $this->assertDirectoryDoesNotExist($this->projectDir . '/existingFiles');
    }

    // A migrated site still importing its theme by hand is warned, since the provider already contributes it
    public function testThemeImportReminderWarnsAboutAStaleAppJsImport(): void
    {
        mkdir($this->projectDir . '/assets/styles/themes', 0775, true);
        file_put_contents($this->projectDir . '/assets/styles/themes/ui.css', ':root {}');
        file_put_contents($this->projectDir . '/assets/app.js', "import './styles/themes/ui.css';\n");
        $this->addThemeProvider();
        $installer = $this->installer();

        $reminder = $installer->themeImportReminder();

        $this->assertNotNull($reminder);
        $this->assertStringContainsString('Remove the stylesheet import', $reminder);
        $this->assertStringContainsString('ui.css', $reminder);
        // install() never writes to app.js: the removal is the developer's own move
        $this->assertSame("import './styles/themes/ui.css';\n", file_get_contents($this->projectDir . '/assets/app.js'));
    }

    // Same through app.css's @import, the other way a theme used to be wired
    public function testThemeImportReminderWarnsAboutAStaleAppCssImport(): void
    {
        mkdir($this->projectDir . '/assets/styles/themes', 0775, true);
        file_put_contents($this->projectDir . '/assets/styles/themes/site.css', ':root {}');
        file_put_contents($this->projectDir . '/assets/styles/app.css', "@import url(\"./themes/site.css\");\n");
        $this->addThemeProvider();
        $installer = $this->installer();

        $reminder = (string) $installer->themeImportReminder();

        $this->assertStringContainsString('Remove the stylesheet import', $reminder);
        $this->assertStringContainsString('site.css', $reminder);
    }

    // The recipe's assets/app.js CSS import is stale too and, as a data: URL blocked by the CSP, breaks the whole entrypoint
    public function testThemeImportReminderWarnsAboutTheRecipeAppCssImport(): void
    {
        mkdir($this->projectDir . '/assets/styles/themes', 0775, true);
        file_put_contents($this->projectDir . '/assets/styles/themes/ui.css', ':root {}');
        file_put_contents($this->projectDir . '/assets/styles/app.css', "body { color: red; }\n");
        file_put_contents($this->projectDir . '/assets/app.js', "import './styles/app.css';\n");
        $this->addThemeProvider();
        $installer = $this->installer();

        $reminder = (string) $installer->themeImportReminder();

        $this->assertStringContainsString('Remove the stylesheet import', $reminder);
        $this->assertStringContainsString('assets/app.js → styles/app.css', $reminder);
    }

    // Without the provider, that import is the only thing loading the theme: advising its removal would take the theme down with it
    public function testThemeImportReminderKeepsTheImportUntilTheProviderIsInstalled(): void
    {
        mkdir($this->projectDir . '/assets/styles/themes', 0775, true);
        file_put_contents($this->projectDir . '/assets/styles/themes/site.css', ':root {}');
        file_put_contents($this->projectDir . '/assets/app.js', "import './styles/themes/site.css';\n");
        $installer = $this->installer();

        $reminder = (string) $installer->themeImportReminder();

        $this->assertStringContainsString('Keep the stylesheet import', $reminder);
        $this->assertStringContainsString('src/Service/ThemeStylesheetProvider.php', $reminder);
    }

    // The normal state of a site on the provider: stylesheets present, nothing importing them
    public function testThemeImportReminderIsNullWhenNothingImportsTheStylesheets(): void
    {
        mkdir($this->projectDir . '/assets/styles/themes', 0775, true);
        file_put_contents($this->projectDir . '/assets/styles/themes/ui.css', ':root {}');
        file_put_contents($this->projectDir . '/assets/styles/themes/site.css', ':root {}');
        file_put_contents($this->projectDir . '/assets/app.js', "import './stimulus_bootstrap.js';\n");
        file_put_contents($this->projectDir . '/assets/styles/app.css', "body { color: red; }\n");
        $installer = $this->installer();

        $this->assertNull($installer->themeImportReminder());
    }

    // A sheet naming itself is not an import - app.css carries its own name in the header comment every site's scaffold writes there
    public function testThemeImportReminderIgnoresAStylesheetNamingItself(): void
    {
        mkdir($this->projectDir . '/assets/styles/themes', 0775, true);
        file_put_contents($this->projectDir . '/assets/styles/themes/ui.css', ':root {}');
        file_put_contents($this->projectDir . '/assets/styles/app.css', "/* app.css - this site's own overrides */\n");
        $this->addThemeProvider();
        $installer = $this->installer();

        $this->assertNull($installer->themeImportReminder());
    }

    // No scaffolded theme yet: nothing to warn about
    public function testThemeImportReminderIsNullWithoutAnyScaffoldedTheme(): void
    {
        $installer = $this->installer();

        $this->assertNull($installer->themeImportReminder());
    }

    // A theme, but nowhere to import it from (neither app.css nor app.js - e.g. a bundle-only test fixture, or a project not using AssetMapper): no reminder, there would be nothing to act on
    public function testThemeImportReminderIsNullWithoutAnyWiringPoint(): void
    {
        mkdir($this->projectDir . '/assets/styles/themes', 0775, true);
        file_put_contents($this->projectDir . '/assets/styles/themes/ui.css', ':root {}');
        $installer = $this->installer();

        $this->assertNull($installer->themeImportReminder());
    }

    // Under assets/styles/ a sheet is named by its bare file name, which prose mentions it just as well as an import does - only a quote or a closing parenthesis after it makes it one
    public function testThemeImportReminderIgnoresASisterStylesheetNamedInProse(): void
    {
        mkdir($this->projectDir . '/assets/styles/themes', 0775, true);
        file_put_contents($this->projectDir . '/assets/styles/themes/ui.css', ':root {}');
        file_put_contents($this->projectDir . '/assets/styles/print.css', '@media print {}');
        file_put_contents($this->projectDir . '/assets/styles/app.css', "/* screen only, see print.css for the rest */\n");
        $this->addThemeProvider();
        $installer = $this->installer();

        $this->assertNull($installer->themeImportReminder());
    }

    // The same name behind an @import is the real thing, delimiter and all
    public function testThemeImportReminderWarnsAboutASisterStylesheetActuallyImported(): void
    {
        mkdir($this->projectDir . '/assets/styles/themes', 0775, true);
        file_put_contents($this->projectDir . '/assets/styles/themes/ui.css', ':root {}');
        file_put_contents($this->projectDir . '/assets/styles/print.css', '@media print {}');
        file_put_contents($this->projectDir . '/assets/styles/app.css', "@import \"print.css\";\n");
        $this->addThemeProvider();
        $installer = $this->installer();

        $reminder = (string) $installer->themeImportReminder();

        $this->assertStringContainsString('assets/styles/app.css → print.css', $reminder);
    }

    // Propagating one upgraded scaffold file must not pass over every other file the project may have diverged on
    public function testInstallRestrictedToAPathLeavesTheRestAlone(): void
    {
        $this->addScaffoldBundle('site-bundle', [
            'src/Scheduler/MaintenanceSchedule.php' => 'new-schedule',
            'src/Kernel.php' => 'new-kernel',
        ]);
        mkdir($this->projectDir . '/src', 0775, true);
        file_put_contents($this->projectDir . '/src/Kernel.php', 'my-own-kernel');

        $result = $this->installer()->install(['src/Scheduler']);

        $this->assertSame(['copied' => 1, 'backedUp' => 0, 'skipped' => 0], $this->counts($result));
        $this->assertSame('new-schedule', file_get_contents($this->projectDir . '/src/Scheduler/MaintenanceSchedule.php'));
        $this->assertSame('my-own-kernel', file_get_contents($this->projectDir . '/src/Kernel.php'));
    }

    // A path names a directory or a file, and never a mere prefix of either: 'src/Scheduler' must leave src/SchedulerOther alone
    public function testAPathIsNotMatchedAsAPrefix(): void
    {
        $this->addScaffoldBundle('site-bundle', ['src/SchedulerOther/Foo.php' => 'foo']);

        $result = $this->installer()->install(['src/Scheduler']);

        $this->assertSame(['copied' => 0, 'backedUp' => 0, 'skipped' => 0], $this->counts($result));
        $this->assertFileDoesNotExist($this->projectDir . '/src/SchedulerOther/Foo.php');
    }

    // A typo, or a path given as it stands in the bundle ('scaffold/src/...'), otherwise reports zero everywhere just like an up-to-date site
    public function testInstallReportsThePathsNoScaffoldFileAnsweredTo(): void
    {
        $this->addScaffoldBundle('site-bundle', ['src/Scheduler/MaintenanceSchedule.php' => 'new-schedule']);

        $result = $this->installer()->install(['src/Scheduler', 'src/Sheduler', 'scaffold/src/Scheduler']);

        $this->assertSame(['src/Sheduler', 'scaffold/src/Scheduler'], $result['unmatched']);
    }

    // A path whose every file is already identical did name something: it's a no-op, not a mistake
    public function testAPathMatchingOnlyUpToDateFilesIsNotReportedAsUnmatched(): void
    {
        $this->addScaffoldBundle('site-bundle', ['src/Scheduler/MaintenanceSchedule.php' => 'same-content']);
        mkdir($this->projectDir . '/src/Scheduler', 0775, true);
        file_put_contents($this->projectDir . '/src/Scheduler/MaintenanceSchedule.php', 'same-content');

        $result = $this->installer()->install(['src/Scheduler']);

        $this->assertSame(['copied' => 0, 'backedUp' => 0, 'skipped' => 1], $this->counts($result));
        $this->assertSame([], $result['unmatched']);
    }

    // A file the bundle withdrew and the site never touched has nothing left to say: it is deleted, which is what the manifest could never do on its own for anything withdrawn before it existed
    public function testInstallDeletesAWithdrawnFileTheSiteNeverTouched(): void
    {
        $this->addScaffoldBundle('site-bundle', ['src/Kernel.php' => 'kernel']);
        $this->addRemovedDeclaration('site-bundle', ['src/Security/EmailVerifier.php' => ['as-delivered']]);
        $this->addProjectFile('src/Security/EmailVerifier.php', 'as-delivered');

        $result = $this->installer()->install();

        $this->assertSame(['src/Security/EmailVerifier.php'], $result['deleted']);
        $this->assertSame([], $result['obsolete']);
        $this->assertFileDoesNotExist($this->projectDir . '/src/Security/EmailVerifier.php');
    }

    // Any version the bundle ever delivered counts as untouched, a site being free to have stopped upgrading several versions ago
    public function testInstallDeletesAWithdrawnFileMatchingAnOlderDeliveredVersion(): void
    {
        $this->addRemovedDeclaration('site-bundle', ['src/Form/RegistrationFormType.php' => ['first-version', 'second-version']]);
        $this->addProjectFile('src/Form/RegistrationFormType.php', 'first-version');

        $result = $this->installer()->install();

        $this->assertSame(['src/Form/RegistrationFormType.php'], $result['deleted']);
        $this->assertFileDoesNotExist($this->projectDir . '/src/Form/RegistrationFormType.php');
    }

    // The manifest is the other witness, and the only one for a version the declaration doesn't list - the file's own record of what was last delivered here
    public function testInstallDeletesAWithdrawnFileMatchingTheManifestAndForgetsItsEntry(): void
    {
        $this->addRemovedDeclaration('site-bundle', ['src/Security/EmailVerifier.php' => ['some-other-version']]);
        $this->addProjectFile('src/Security/EmailVerifier.php', 'what-this-site-got');
        $this->recordAsDelivered('src/Security/EmailVerifier.php', 'what-this-site-got');

        $result = $this->installer()->install();

        $this->assertSame(['src/Security/EmailVerifier.php'], $result['deleted']);
        $manifest = json_decode((string) file_get_contents($this->projectDir . '/.c975l-scaffold.json'), true);
        $this->assertArrayNotHasKey('src/Security/EmailVerifier.php', $manifest);
    }

    // The same stance as a file that merely changed: what the site wrote is never deleted behind its back, it is reported with the bundle that withdrew it
    public function testInstallLeavesAWithdrawnFileTheSiteCustomizedInPlaceAndReportsIt(): void
    {
        $this->addRemovedDeclaration('site-bundle', ['src/Security/EmailVerifier.php' => ['as-delivered']]);
        $this->addProjectFile('src/Security/EmailVerifier.php', 'my-own-verifier');

        $result = $this->installer()->install();

        $this->assertSame([], $result['deleted']);
        $this->assertSame(['src/Security/EmailVerifier.php' => 'site-bundle'], $result['obsolete']);
        $this->assertSame('my-own-verifier', file_get_contents($this->projectDir . '/src/Security/EmailVerifier.php'));
    }

    // --force deletes it too, and still never erases: the site's own version goes to existingFiles/, exactly as an overwrite does
    public function testForceDeletesACustomizedWithdrawnFileIntoTheBackupDirectory(): void
    {
        $this->addRemovedDeclaration('site-bundle', ['src/Security/EmailVerifier.php' => ['as-delivered']]);
        $this->addProjectFile('src/Security/EmailVerifier.php', 'my-own-verifier');

        $result = $this->installer()->install([], false, true);

        $this->assertSame(['src/Security/EmailVerifier.php'], $result['deleted']);
        $this->assertSame([], $result['obsolete']);
        $this->assertSame(1, $result['backedUp']);
        $this->assertFileDoesNotExist($this->projectDir . '/src/Security/EmailVerifier.php');
        $this->assertSame('my-own-verifier', file_get_contents($this->projectDir . '/existingFiles/src/Security/EmailVerifier.php.old'));
    }

    // A customized withdrawn file the site chose to keep is acknowledged like a divergence: named once, then neither reported nor deleted by the runs after
    public function testAcknowledgeKeepsACustomizedWithdrawnFileQuietAndInPlace(): void
    {
        $this->addRemovedDeclaration('site-bundle', ['translations/messages.fr.xlf' => ['as-delivered']]);
        $this->addProjectFile('translations/messages.fr.xlf', 'my-own-messages');
        $installer = $this->installer();

        $result = $installer->acknowledge();

        $this->assertSame(['translations/messages.fr.xlf'], $result['files']);
        $this->assertSame([], $result['unmatched']);
        $install = $installer->install();
        $this->assertSame([], $install['obsolete']);
        $this->assertSame([], $install['deleted']);
        $this->assertSame('my-own-messages', file_get_contents($this->projectDir . '/translations/messages.fr.xlf'));
    }

    // Kept is not locked: --force still takes it away, into the backup directory like any other customized withdrawn file
    public function testForceStillDeletesAnAcknowledgedWithdrawnFile(): void
    {
        $this->addRemovedDeclaration('site-bundle', ['translations/messages.fr.xlf' => ['as-delivered']]);
        $this->addProjectFile('translations/messages.fr.xlf', 'my-own-messages');
        $installer = $this->installer();
        $installer->acknowledge();

        $result = $installer->install([], false, true);

        $this->assertSame(['translations/messages.fr.xlf'], $result['deleted']);
        $this->assertSame('my-own-messages', file_get_contents($this->projectDir . '/existingFiles/translations/messages.fr.xlf.old'));
    }

    // acknowledge() looks for withdrawn files in dry run, which forgets the manifest entry of one it would delete: that entry is what still gets it deleted next time, so it must survive
    public function testAcknowledgeLeavesTheEntryOfAnUntouchedWithdrawnFileAlone(): void
    {
        $this->addRemovedDeclaration('site-bundle', ['src/Security/EmailVerifier.php' => ['some-other-version']]);
        $this->addProjectFile('src/Security/EmailVerifier.php', 'what-this-site-got');
        $this->recordAsDelivered('src/Security/EmailVerifier.php', 'what-this-site-got');
        $installer = $this->installer();

        $this->assertSame([], $installer->acknowledge()['files']);

        $this->assertSame(['src/Security/EmailVerifier.php'], $installer->install()['deleted']);
    }

    // A path one bundle withdrew while another still ships it was moved between bundles, not withdrawn - deleting it would take the file the same run has just delivered
    public function testInstallKeepsAWithdrawnPathAnotherBundleStillShips(): void
    {
        $this->addScaffoldBundle('config-bundle', ['src/Security/UserChecker.php' => 'now-shipped-here']);
        $this->addRemovedDeclaration('site-bundle', ['src/Security/UserChecker.php' => ['now-shipped-here']]);

        $result = $this->installer()->install();

        $this->assertSame([], $result['deleted']);
        $this->assertSame('now-shipped-here', file_get_contents($this->projectDir . '/src/Security/UserChecker.php'));
    }

    // A site that never had the file, or deleted it long ago, has nothing to be told about
    public function testInstallReportsNothingForAWithdrawnFileTheProjectDoesNotHave(): void
    {
        $this->addRemovedDeclaration('site-bundle', ['src/Security/EmailVerifier.php' => ['as-delivered']]);

        $result = $this->installer()->install();

        $this->assertSame([], $result['deleted']);
        $this->assertSame([], $result['obsolete']);
    }

    // Propagating one upgraded file must not delete anything on the way, a narrowed run being the safe way to touch a site
    public function testInstallRestrictedToAPathDeletesNothingOutsideIt(): void
    {
        $this->addScaffoldBundle('site-bundle', ['src/Scheduler/MaintenanceSchedule.php' => 'new-schedule']);
        $this->addRemovedDeclaration('site-bundle', ['src/Security/EmailVerifier.php' => ['as-delivered']]);
        $this->addProjectFile('src/Security/EmailVerifier.php', 'as-delivered');

        $result = $this->installer()->install(['src/Scheduler']);

        $this->assertSame([], $result['deleted']);
        $this->assertFileExists($this->projectDir . '/src/Security/EmailVerifier.php');
    }

    // A dry run reports the deletion without performing it, which is what makes it worth running before the real one
    public function testDryRunReportsTheDeletionWithoutPerformingIt(): void
    {
        $this->addRemovedDeclaration('site-bundle', ['src/Security/EmailVerifier.php' => ['as-delivered']]);
        $this->addProjectFile('src/Security/EmailVerifier.php', 'as-delivered');

        $result = $this->installer()->install([], true);

        $this->assertSame(['src/Security/EmailVerifier.php'], $result['deleted']);
        $this->assertSame('as-delivered', file_get_contents($this->projectDir . '/src/Security/EmailVerifier.php'));
    }

    // A dry run reports what would happen and writes nothing at all - not the copy, not the backup, not the .gitignore, not the manifest
    public function testDryRunWritesNothing(): void
    {
        $this->addScaffoldBundle('site-bundle', ['src/Kernel.php' => 'new-content']);
        mkdir($this->projectDir . '/src', 0775, true);
        file_put_contents($this->projectDir . '/src/Kernel.php', 'original-content');

        $result = $this->installer()->install([], true, true);

        $this->assertSame(['copied' => 1, 'backedUp' => 1, 'skipped' => 0], $this->counts($result));
        $this->assertSame(['src/Kernel.php'], $result['files']);
        $this->assertSame('original-content', file_get_contents($this->projectDir . '/src/Kernel.php'));
        $this->assertFileDoesNotExist($this->projectDir . '/existingFiles/src/Kernel.php.old');
        $this->assertFileDoesNotExist($this->projectDir . '/.gitignore');
        $this->assertFileDoesNotExist($this->projectDir . '/.c975l-scaffold.json');
    }

    // A catalogue in a language the site does not offer would only have to be kept complete for nobody
    #[DataProvider('offeredLocales')]
    public function testInstallDeliversOnlyTheCataloguesOfTheLanguagesOffered(array $enabledLocales, string $defaultLocale, array $expected): void
    {
        $this->addScaffoldBundle('config-bundle', array_fill_keys(
            array_map(static fn (string $locale): string => 'translations/validators.' . $locale . '.xlf', ['de', 'en', 'fr', 'no', 'pt']),
            'catalogue'
        ));

        $result = $this->installer($enabledLocales, $defaultLocale)->install();

        $this->assertSame($expected, $this->validatorsLocales());
        $this->assertSame([], $result['unoffered']);
    }

    /** @return iterable<string, array{list<string>, string, list<string>}> */
    public static function offeredLocales(): iterable
    {
        yield 'none declared' => [[], 'fr', ['fr']];
        yield 'two declared' => [['fr', 'en'], 'fr', ['en', 'fr']];
        yield 'regional ones read their parent' => [['pt_BR', 'nb'], 'pt_BR', ['no', 'pt']];
        yield 'regional default, English not needed' => [[], 'fr_CA', ['fr']];
        yield 'default not shipped, English standing in' => [[], 'ja', ['en']];
    }

    // The domain carries its own suffix, and a name without a language belongs to every site
    public function testInstallReadsTheLanguageFromTheEndOfTheName(): void
    {
        $this->addScaffoldBundle('config-bundle', [
            'translations/story+intl-icu.de.xlf' => 'german',
            'translations/story+intl-icu.fr.xlf' => 'french',
            'translations/README.md' => 'readme',
            'translations/notes.draft.txt' => 'notes',
        ]);

        $result = $this->installer()->install();

        $this->assertEqualsCanonicalizing(['translations/story+intl-icu.fr.xlf', 'translations/README.md', 'translations/notes.draft.txt'], $result['files']);
    }

    // What an earlier version delivered in every language is taken back, its manifest entry with it
    public function testInstallTakesBackAnUntouchedCatalogueOfALanguageNotOffered(): void
    {
        $this->addScaffoldBundle('config-bundle', ['translations/validators.de.xlf' => 'newer']);
        $this->addProjectFile('translations/validators.de.xlf', 'as-delivered');
        $this->recordAsDelivered('translations/validators.de.xlf', 'as-delivered');

        $dryRun = $this->installer()->install([], true);
        $this->assertSame(['translations/validators.de.xlf'], $dryRun['unoffered']);
        $this->assertFileExists($this->projectDir . '/translations/validators.de.xlf');

        $result = $this->installer()->install();

        $this->assertSame(['translations/validators.de.xlf'], $result['unoffered']);
        $this->assertFileDoesNotExist($this->projectDir . '/translations/validators.de.xlf');
        $this->assertSame([], $this->installer()->manifest());
    }

    // A translation under way before its language is declared: never delivered here, so not ours to delete, even identical to the scaffold
    public function testInstallKeepsACatalogueTheManifestDoesNotKnow(): void
    {
        $this->addScaffoldBundle('config-bundle', ['translations/validators.de.xlf' => 'same']);
        $this->addProjectFile('translations/validators.de.xlf', 'same');

        $result = $this->installer()->install([], false, true);

        $this->assertSame([], $result['unoffered']);
        $this->assertSame([], $this->installer()->manifest());
        $this->assertFileExists($this->projectDir . '/translations/validators.de.xlf');
    }

    // Completed by the site: left in place, neither reported nor overwritten, whatever the scaffold ships since
    public function testInstallKeepsACustomizedCatalogueOfALanguageNotOffered(): void
    {
        $this->addScaffoldBundle('config-bundle', ['translations/validators.de.xlf' => 'newer']);
        $this->addProjectFile('translations/validators.de.xlf', 'completed');
        $this->recordAsDelivered('translations/validators.de.xlf', 'as-delivered');

        $result = $this->installer()->install([], false, true);

        $this->assertSame([[], [], []], [$result['unoffered'], $result['diverged'], $result['files']]);
        $this->assertSame('completed', file_get_contents($this->projectDir . '/translations/validators.de.xlf'));
    }

    // Acknowledging goes through a dry delivery, which must forget nothing of what is still there
    public function testAcknowledgeKeepsTheEntryOfACatalogueNotYetTakenBack(): void
    {
        $this->addScaffoldBundle('config-bundle', ['translations/validators.de.xlf' => 'same']);
        $this->addProjectFile('translations/validators.de.xlf', 'same');
        $this->recordAsDelivered('translations/validators.de.xlf', 'same');

        $this->installer()->acknowledge();

        $this->assertArrayHasKey('translations/validators.de.xlf', $this->installer()->manifest());
        $this->assertFileExists($this->projectDir . '/translations/validators.de.xlf');
    }
}
