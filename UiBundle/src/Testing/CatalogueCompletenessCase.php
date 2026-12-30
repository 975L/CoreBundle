<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Testing;

use PHPUnit\Framework\TestCase;

// Extend it to check every language file of a domain holds the same non-empty keys as its source, as Symfony's fallback hides the gaps
abstract class CatalogueCompletenessCase extends TestCase
{
    // The language a c975L bundle is written in, and the one every other file of a domain is measured against
    protected const string SOURCE_LOCALE = 'fr';

    abstract protected static function translationsDirectory(): string;

    public function testEveryLanguageOfADomainSaysTheSameThings(): void
    {
        $domains = $this->domains();

        $this->assertNotSame([], $domains, sprintf('No translation file found in "%s".', static::translationsDirectory()));

        foreach ($domains as $domain => $files) {
            $source = $files[static::SOURCE_LOCALE] ?? null;

            $this->assertNotNull($source, sprintf('Domain "%s" has no "%s" file, which is the one every other is measured against.', $domain, static::SOURCE_LOCALE));

            $expected = $this->units($source);

            foreach ($files as $locale => $file) {
                if (static::SOURCE_LOCALE === $locale) {
                    continue;
                }

                $units = $this->units($file);

                $missing = array_keys(array_diff_key($expected, $units));
                $this->assertSame([], $missing, sprintf('"%s.%s" is missing %d key(s) of the %s file: %s', $domain, $locale, \count($missing), static::SOURCE_LOCALE, implode(', ', \array_slice($missing, 0, 5))));

                $extra = array_keys(array_diff_key($units, $expected));
                $this->assertSame([], $extra, sprintf('"%s.%s" holds %d key(s) the %s file does not: %s', $domain, $locale, \count($extra), static::SOURCE_LOCALE, implode(', ', \array_slice($extra, 0, 5))));

                $empty = array_keys(array_filter($units, static fn (string $value): bool => '' === trim($value)));
                $this->assertSame([], $empty, sprintf('"%s.%s" leaves %d key(s) blank: %s', $domain, $locale, \count($empty), implode(', ', \array_slice($empty, 0, 5))));
            }
        }
    }

    // This bundle's translation files grouped by domain across languages
    /** @return array<string, array<string, string>> domain => locale => path */
    private function domains(): array
    {
        $domains = [];

        foreach (glob(rtrim(static::translationsDirectory(), '/') . '/*.xlf') ?: [] as $file) {
            if (1 === preg_match('/^(?<domain>.+)\.(?<locale>[a-z]{2}(?:_[A-Z]{2})?)\.xlf$/', basename($file), $matches)) {
                $domains[$matches['domain']][$matches['locale']] = $file;
            }
        }

        ksort($domains);

        return $domains;
    }

    // One file's translations by key, read with SimpleXML since Symfony's loader silently drops blank targets
    /** @return array<string, string> key => the words that language holds */
    private function units(string $file): array
    {
        $xml = simplexml_load_file($file);

        $this->assertNotFalse($xml, sprintf('"%s" is not readable as XML.', basename($file)));

        $units = [];

        foreach ($xml->file->body->{'trans-unit'} ?? [] as $unit) {
            $key = trim((string) $unit->source);
            if ('' !== $key) {
                $units[$key] = (string) $unit->target;
            }
        }

        $this->assertNotSame([], $units, sprintf('"%s" holds no trans-unit at all.', basename($file)));

        return $units;
    }
}
