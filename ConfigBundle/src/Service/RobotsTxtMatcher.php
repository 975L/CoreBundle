<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Service;

use Symfony\Component\DependencyInjection\Attribute\Exclude;

// Whether robots.txt allows a path per Google's rules (specific group, longest match, Allow wins ties); #[Exclude] as a value object
#[Exclude]
final class RobotsTxtMatcher
{
    // The fields that carry a rule - every other line (Sitemap, Crawl-delay, Host...) says nothing about whether a path may be crawled
    private const array RULE_FIELDS = ['allow', 'disallow'];

    // @param list<array{allow: bool, pattern: string}> $rules
    private function __construct(
        private readonly array $rules,
    ) {
    }

    // The crawler's own group, else the wildcard, else none (all allowed); matched by exact name, enough for '*' and 'Googlebot'
    public static function for(string $content, string $userAgent = '*'): self
    {
        $groups = self::parseGroups($content);
        $agent = strtolower($userAgent);

        return new self($groups[$agent] ?? $groups['*'] ?? []);
    }

    // True unless a Disallow matches more specifically than any Allow, the longest pattern deciding; allowed when nothing matches
    public function allows(string $path): bool
    {
        $path = '' === $path ? '/' : $path;
        $best = null;

        foreach ($this->rules as $rule) {
            if (!self::matches($rule['pattern'], $path)) {
                continue;
            }

            $length = \strlen($rule['pattern']);
            if (null === $best || $length > $best['length'] || ($length === $best['length'] && $rule['allow'])) {
                $best = ['length' => $length, 'allow' => $rule['allow']];
            }
        }

        return null === $best || $best['allow'];
    }

    // Rules of each group keyed by crawler, a User-agent after a rule opening a new group @return array<string, list<array{allow: bool, pattern: string}>>
    private static function parseGroups(string $content): array
    {
        $groups = [];
        $agents = [];
        $expectingAgents = true;

        foreach (preg_split('/\r\n|\r|\n/', $content) as $line) {
            $line = trim(preg_replace('/#.*/', '', $line));
            if ('' === $line || !str_contains($line, ':')) {
                continue;
            }

            [$field, $value] = explode(':', $line, 2);
            $field = strtolower(trim($field));
            $value = trim($value);

            if ('user-agent' === $field) {
                if (!$expectingAgents) {
                    $agents = [];
                    $expectingAgents = true;
                }
                if ('' !== $value) {
                    $agents[] = strtolower($value);
                }

                continue;
            }

            if (!\in_array($field, self::RULE_FIELDS, true) || [] === $agents) {
                continue;
            }

            $expectingAgents = false;

            // A group is registered even with an empty rule, else "Disallow:" for Googlebot would fall back to the wildcard group
            foreach ($agents as $agent) {
                $groups[$agent] ??= [];
            }

            // An empty value carries no rule: "Disallow:" is how a file allows everything, and an "Allow:" with nothing to allow says as little
            if ('' === $value) {
                continue;
            }

            foreach ($agents as $agent) {
                $groups[$agent][] = ['allow' => 'allow' === $field, 'pattern' => self::normalizePattern($value)];
            }
        }

        return $groups;
    }

    // Patterns start at the root even without a leading slash, so rules aren't silently ignored; a leading wildcard is left alone
    private static function normalizePattern(string $pattern): string
    {
        return str_starts_with($pattern, '/') || str_starts_with($pattern, '*') ? $pattern : '/' . $pattern;
    }

    // Prefix match, with the two wildcards robots.txt allows: "*" for any run of characters, and a trailing "$" anchoring the pattern to the end of the path
    private static function matches(string $pattern, string $path): bool
    {
        $anchored = str_ends_with($pattern, '$');
        if ($anchored) {
            $pattern = substr($pattern, 0, -1);
        }

        $regex = str_replace('\*', '.*', preg_quote($pattern, '#'));

        return 1 === preg_match('#^' . $regex . ($anchored ? '$' : '') . '#', $path);
    }
}
