<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Test;

use PHPUnit\Framework\TestCase;

// A narration is never drawn, so a key missing from its catalogue shows nowhere: the films read the fallback and nobody notices until one is filmed. Extended once per bundle shipping narrations, see ConfigBundle's README
abstract class NarrationCatalogueTestCase extends TestCase
{
    // Every locale a c975L bundle speaks
    private const array LOCALES = ['en', 'fr', 'es'];

    // The bundle's root, holding its "src/" and its "translations/"
    abstract protected function bundleDirectory(): string;

    // The domain of the bundle's drawn texts, its narrations being read in the same one suffixed with "_narration"
    abstract protected function domain(): string;

    public function testEveryDeclaredNarrationIsShippedInEveryLocale(): void
    {
        $declared = $this->declared();
        $this->assertNotEmpty($declared, 'No narration declared in "src/", the test itself is broken.');

        foreach (self::LOCALES as $locale) {
            $catalogue = $this->catalogue($locale);

            foreach ($declared as $file => $keys) {
                $this->assertSame([], array_values(array_diff($keys, $catalogue)), sprintf('"%s" declares narrations "%s_narration.%s.xlf" does not ship.', $file, $this->domain(), $locale));
            }
        }
    }

    // The other way round: a narration nobody declares any more is dead weight in a catalogue written by hand
    public function testNoNarrationIsShippedWithoutBeingDeclared(): void
    {
        $declared = array_merge(...array_values($this->declared()));

        $this->assertSame([], array_values(array_diff($this->catalogue('en'), $declared)), sprintf('"%s_narration.en.xlf" ships narrations nothing in "src/" declares any more.', $this->domain()));
    }

    // Every narration key named in a source: written out, or derived by AbstractGuidedProjectProvider::project() from a project's name and its steps' keys
    /** @return list<string> */
    final protected static function narrationKeys(string $source): array
    {
        preg_match_all('/\'narration\'\s*=>\s*\'([a-z]\w*\.[\w.-]+)\'\s*[,\]]/', $source, $written);
        $keys = $written[1];

        // One method writes one project, its steps sometimes built before the call naming it
        foreach (preg_split('/\bfunction\s+\w+\s*\(/', $source) ?: [] as $method) {
            if (1 !== preg_match('/::project\(\s*\'(\w+)\'/', $method, $project)) {
                continue;
            }

            // A step runs from its "key" to the next one, and derives nothing when it sets its own narration, null included
            preg_match_all('/\'key\'\s*=>\s*\'(\w+)\'((?:(?!\'key\'\s*=>).)*)/s', $method, $steps, \PREG_SET_ORDER);

            foreach ($steps as [, $key, $rest]) {
                if (!str_contains($rest, "'narration' =>")) {
                    $keys[] = 'narration.guided_step_' . $project[1] . '_' . $key;
                }
            }
        }

        return $keys;
    }

    // The keys of every source of the bundle, by the file naming them
    /** @return array<string, list<string>> */
    private function declared(): array
    {
        $declared = [];
        $root = $this->bundleDirectory() . '/src';

        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS)) as $file) {
            $keys = 'php' === $file->getExtension() ? self::narrationKeys((string) file_get_contents($file->getPathname())) : [];

            if ([] !== $keys) {
                $declared[substr($file->getPathname(), \strlen($root) + 1)] = $keys;
            }
        }

        return $declared;
    }

    /** @return list<string> */
    private function catalogue(string $locale): array
    {
        $path = $this->bundleDirectory() . '/translations/' . $this->domain() . '_narration.' . $locale . '.xlf';
        $this->assertFileExists($path);
        $keys = [];

        foreach (simplexml_load_file($path)->file->body->{'trans-unit'} as $unit) {
            $keys[] = (string) $unit->source;
        }

        return $keys;
    }
}
