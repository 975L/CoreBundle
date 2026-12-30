<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Command;

use c975L\ConfigBundle\Management\ImportmapRegistry;
use c975L\ConfigBundle\Service\ImportmapSpecifierLocator;
use Symfony\Component\AssetMapper\AssetMapperRepository;
use Symfony\Component\AssetMapper\ImportMap\ImportMapConfigReader;
use Symfony\Component\AssetMapper\ImportMap\ImportMapEntries;
use Symfony\Component\AssetMapper\ImportMap\ImportMapEntry;
use Symfony\Component\AssetMapper\ImportMap\ImportMapType;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[AsCommand(
    name: 'c975l:config:check-importmap',
    description: 'Adds any importmap.php entry missing from the app - the ones contributed by an ImportmapProviderInterface (see readme), plus the third-party packages the c975L bundles\' own JS imports. Safe to run on every composer update, never touches an entry already present'
)]
class CheckImportmapCommand extends Command
{
    public function __construct(
        private readonly ImportmapRegistry $importmapRegistry,
        private readonly ImportmapSpecifierLocator $specifierLocator,
        #[Autowire(service: 'asset_mapper.importmap.config_reader')]
        private readonly ImportMapConfigReader $configReader,
        #[Autowire(service: 'asset_mapper.repository')]
        private readonly AssetMapperRepository $assetMapperRepository,
        #[Autowire(param: 'kernel.project_dir')]
        private readonly string $projectDir,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $this->warnOnControllersJson($io);
        $entries = $this->configReader->getEntries();

        $added = [];
        $repaired = [];
        foreach ($this->importmapRegistry->all() as $importName => $data) {
            $entry = ImportMapEntry::createLocal(
                $importName,
                ImportMapType::from($data['type'] ?? 'js'),
                $data['path'],
                $data['entrypoint'] ?? false,
            );

            if (!$entries->has($importName)) {
                $entries->add($entry);
                $added[] = $importName;

                continue;
            }

            // An entry pointing where AssetMapper cannot serve is repointed to its bundle's real directory; an override that still resolves is kept
            $current = $entries->get($importName);
            if ($current->path !== $data['path'] && !$this->isServable($current->path)) {
                $entries->add($entry);
                $repaired[] = sprintf('%s: %s → %s', $importName, $current->path, $data['path']);
            }
        }

        $added = array_merge($added, $this->addMissingBareSpecifiers($entries, $io));
        $this->warnOnDeadPaths($entries, $io);

        if (!$added && !$repaired) {
            $io->success('importmap.php is already up to date.');

            return Command::SUCCESS;
        }

        $this->configReader->writeEntries($entries);

        if ($added) {
            $io->success(sprintf('%d entry(ies) added to importmap.php:', count($added)));
            $io->listing($added);
        }

        if ($repaired) {
            $io->success(sprintf('%d entry(ies) repointed at their new path:', count($repaired)));
            $io->listing($repaired);
        }

        return Command::SUCCESS;
    }

    // Reports unservable local importmap entries no provider claims, which would 500, skipping remote packages
    private function warnOnDeadPaths(ImportMapEntries $entries, SymfonyStyle $io): void
    {
        $known = $this->importmapRegistry->all();
        $dead = [];

        foreach ($entries as $entry) {
            if ($entry->isRemotePackage() || isset($known[$entry->importName]) || $this->isServable($entry->path)) {
                continue;
            }

            $dead[] = sprintf('%s (%s)', $entry->importName, $entry->path);
        }

        if ($dead) {
            $io->warning(sprintf(
                "Declared in importmap.php but out of AssetMapper's reach - gone from disk, or sitting outside the mapped paths: %s.\nAny page loading one of them answers 500. Fix the path, or drop the entry if what it pointed at is gone.",
                implode(', ', $dead)
            ));
        }
    }

    // Checks AssetMapper can serve the path, files outside mapped paths breaking pages, resolving symlinks both sides
    private function isServable(string $path): bool
    {
        // The importmap reader resolves the paths, as doing it by hand reported existing absolute overrides as missing
        return null !== $this->assetMapperRepository->findLogicalPath($this->configReader->convertPathToFilesystemPath($path));
    }

    // Adds importmap entries for bare imports in c975L bundle JS that a missing Flex recipe would break
    private function addMissingBareSpecifiers(ImportMapEntries $entries, SymfonyStyle $io): array
    {
        $added = [];
        $unresolved = [];

        foreach ($this->specifierLocator->findBareSpecifiers() as $specifier) {
            if ($entries->has($specifier)) {
                continue;
            }

            $path = $this->specifierLocator->resolvePath($specifier);
            if (null === $path) {
                $unresolved[] = $specifier;

                continue;
            }

            $entries->add(ImportMapEntry::createLocal($specifier, ImportMapType::JS, $path, false));
            $added[] = $specifier;
        }

        if ($unresolved) {
            $io->warning(sprintf(
                "Imported by a c975L bundle's JS but missing from importmap.php, and not found in vendor/: %s.\nThe browser won't be able to resolve that specifier and the whole module importing it will fail. Install the package, or add the entry by hand.",
                implode(', ', $unresolved)
            ));
        }

        return $added;
    }

    // Flex recipes write assets/controllers.json in ways that cost every front-end page, or break it. Only warns - rewriting the app's controllers.json isn't this command's job
    private function warnOnControllersJson(SymfonyStyle $io): void
    {
        $file = $this->projectDir . '/assets/controllers.json';
        if (!is_file($file)) {
            return;
        }

        $config = json_decode((string) file_get_contents($file), true);
        if (!is_array($config)) {
            return;
        }

        // symfony/ux-chartjs' makes startStimulusApp() import chart.js on every page and the dashboard register the controller a second time (see readme)
        if (true === ($config['controllers']['@symfony/ux-chartjs']['chart']['enabled'] ?? false)) {
            $io->warning('assets/controllers.json enables "@symfony/ux-chartjs": chart.js is loaded on every page of the site and registered several times on the dashboard. Set "enabled" to false - ConfigBundle registers that controller itself (see readme).');
        }

        // symfony/ux-live-component's is fetched eagerly, 16 kB of script on every page when only a search form uses it
        $live = $config['controllers']['@symfony/ux-live-component']['live'] ?? [];
        if (true === ($live['enabled'] ?? false) && 'lazy' !== ($live['fetch'] ?? 'eager')) {
            $io->warning('assets/controllers.json fetches "@symfony/ux-live-component" eagerly: its controller is loaded on every page of the site. Set "fetch" to "lazy" - it is then loaded on the pages holding a live component only.');
        }

        $this->warnOnAutoimportedCss($config, $io);
    }

    // A stylesheet a recipe autoimports is served as a "data:" module, which a CSP without "data:" in script-src refuses: the module importing it fails, and with it every Stimulus controller of the site
    /** @param array<mixed> $config */
    private function warnOnAutoimportedCss(array $config, SymfonyStyle $io): void
    {
        $stylesheets = [];
        foreach ((array) ($config['controllers'] ?? []) as $controllers) {
            foreach ((array) $controllers as $controller) {
                foreach ((array) ($controller['autoimport'] ?? []) as $path => $on) {
                    if (true === $on && str_ends_with((string) $path, '.css')) {
                        $stylesheets[] = $path;
                    }
                }
            }
        }

        if ($stylesheets) {
            $io->warning(sprintf('assets/controllers.json autoimports %s: a stylesheet imported from JavaScript is served as a "data:" module that the Content Security Policy refuses, which stops every Stimulus controller of the site. Set it to false, and style what needs it in the site\'s own CSS.', implode(', ', $stylesheets)));
        }
    }
}
