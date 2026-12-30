<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Management;

use Symfony\Component\DependencyInjection\Attribute\When;

// Turns profile numbers into offences, ignoring timings and cache misses which say nothing about production
#[When('dev')]
class DevProfileAnalyzer
{
    public const LEVEL_ERROR = 'error';
    public const LEVEL_WARNING = 'warning';

    // A page whose rendering needs more queries than this is doing something the repositories should be doing in one go
    public const MAX_QUERIES = 30;
    public const MAX_QUERIES_ERROR = 60;

    // Groups identical sql to catch n+1, thresholds set high since sibling blocks repeat shapes by construction
    public const MAX_DUPLICATE_QUERIES = 6;
    public const MAX_DUPLICATE_QUERIES_ERROR = 9;

    // More than one transaction per request means a flush in a loop or a listener, costing the database not the page
    public const MAX_TRANSACTIONS = 1;
    public const MAX_TRANSACTIONS_ERROR = 5;

    // Deliberately high, since block themes render 45 to 110 small templates, only catching per-item loops
    public const MAX_TEMPLATES = 150;

    // The sql of the worst offender is quoted in the report - kept short enough to stay readable in a terminal
    private const int SQL_EXCERPT_LENGTH = 120;

    private const int MAX_LISTED_ITEMS = 5;

    // One entry per offence: ['level' => self::LEVEL_*, 'area' => string, 'message' => string]. Empty means the page is clean
    public function analyze(array $metrics): array
    {
        if (null !== ($metrics['error'] ?? null)) {
            return [[
                'level' => self::LEVEL_ERROR,
                'area' => 'Kernel',
                'message' => sprintf('The request failed: %s', $metrics['error']),
            ]];
        }

        $statusCode = $metrics['statusCode'] ?? 0;
        if (200 !== $statusCode) {
            return [$this->statusCodeIssue($statusCode)];
        }

        return array_merge(
            $this->analyzeQueryCount($metrics),
            $this->analyzeDuplicateQueries($metrics),
            $this->analyzeTransactions($metrics),
            $this->analyzeDeprecations($metrics),
            $this->analyzeTranslations($metrics),
            $this->analyzeRendering($metrics),
        );
    }

    // A redirect is usually the firewall, not an offence, but reported since nothing was profiled
    private function statusCodeIssue(int $statusCode): array
    {
        if ($statusCode >= 300 && $statusCode < 400) {
            return [
                'level' => self::LEVEL_WARNING,
                'area' => 'Response',
                'message' => sprintf('Redirect (%d), page not analysed', $statusCode),
            ];
        }

        return [
            'level' => self::LEVEL_ERROR,
            'area' => 'Response',
            'message' => sprintf('The page answers %d', $statusCode),
        ];
    }

    private function analyzeQueryCount(array $metrics): array
    {
        $queries = $metrics['queries'] ?? 0;
        if ($queries <= self::MAX_QUERIES) {
            return [];
        }

        return [[
            'level' => $queries > self::MAX_QUERIES_ERROR ? self::LEVEL_ERROR : self::LEVEL_WARNING,
            'area' => 'Doctrine',
            'message' => sprintf('%d SQL queries (threshold %d) in %s ms', $queries, self::MAX_QUERIES, $metrics['queryTime'] ?? 0),
        ]];
    }

    private function analyzeDuplicateQueries(array $metrics): array
    {
        $duplicates = $metrics['duplicateQueries'] ?? 0;
        if ($duplicates <= self::MAX_DUPLICATE_QUERIES) {
            return [];
        }

        $worst = $metrics['worstDuplicateQuery'] ?? null;

        return [[
            'level' => $duplicates > self::MAX_DUPLICATE_QUERIES_ERROR ? self::LEVEL_ERROR : self::LEVEL_WARNING,
            'area' => 'Doctrine',
            'message' => sprintf(
                '%d repeats of a same SQL (n+1)%s',
                $duplicates,
                null !== $worst ? sprintf(', including %d times: %s', $worst['count'], $this->excerpt($worst['sql'])) : ''
            ),
        ]];
    }

    // Two offences, since one empty transaction is a different fix from many
    private function analyzeTransactions(array $metrics): array
    {
        $issues = [];

        $transactions = $metrics['transactions'] ?? 0;
        if ($transactions > self::MAX_TRANSACTIONS) {
            $issues[] = [
                'level' => $transactions > self::MAX_TRANSACTIONS_ERROR ? self::LEVEL_ERROR : self::LEVEL_WARNING,
                'area' => 'Doctrine',
                'message' => sprintf('%d transactions opened (threshold %d): one flush() per entity, or a listener flushing on its own', $transactions, self::MAX_TRANSACTIONS),
            ];
        }

        $empty = $metrics['emptyTransactions'] ?? 0;
        if ($empty > 0) {
            $issues[] = [
                'level' => self::LEVEL_WARNING,
                'area' => 'Doctrine',
                'message' => sprintf('%d transaction(s) opened without a single write', $empty),
            ];
        }

        return $issues;
    }

    private function analyzeDeprecations(array $metrics): array
    {
        $issues = [];

        $deprecations = $metrics['deprecations'] ?? 0;
        if ($deprecations > 0) {
            $issues[] = [
                'level' => self::LEVEL_WARNING,
                'area' => 'Deprecations',
                'message' => sprintf('%d deprecation(s)%s', $deprecations, $this->listed($metrics['deprecationMessages'] ?? [])),
            ];
        }

        $logErrors = $metrics['logErrors'] ?? 0;
        if ($logErrors > 0) {
            $issues[] = [
                'level' => self::LEVEL_ERROR,
                'area' => 'Logs',
                'message' => sprintf('%d error(s) logged while rendering', $logErrors),
            ];
        }

        return $issues;
    }

    private function analyzeTranslations(array $metrics): array
    {
        $issues = [];

        $missing = $metrics['missingTranslations'] ?? 0;
        if ($missing > 0) {
            $issues[] = [
                'level' => self::LEVEL_ERROR,
                'area' => 'Translations',
                'message' => sprintf('%d key(s) with no translation%s', $missing, $this->listed($metrics['missingTranslationKeys'] ?? [])),
            ];
        }

        $fallbacks = $metrics['fallbackTranslations'] ?? 0;
        if ($fallbacks > 0) {
            $issues[] = [
                'level' => self::LEVEL_WARNING,
                'area' => 'Translations',
                'message' => sprintf('%d key(s) served from the fallback locale', $fallbacks),
            ];
        }

        return $issues;
    }

    private function analyzeRendering(array $metrics): array
    {
        $issues = [];

        // Rendering a page must never wait on somebody else's server: whatever it needs from an api belongs in a command writing to the database, or at worst behind a cache
        $httpRequests = $metrics['httpRequests'] ?? 0;
        if ($httpRequests > 0) {
            $issues[] = [
                'level' => self::LEVEL_ERROR,
                'area' => 'HttpClient',
                'message' => sprintf('%d external HTTP call(s) while rendering', $httpRequests),
            ];
        }

        $templates = $metrics['templates'] ?? 0;
        if ($templates > self::MAX_TEMPLATES) {
            $issues[] = [
                'level' => self::LEVEL_WARNING,
                'area' => 'Twig',
                'message' => sprintf('%d templates rendered (threshold %d) in %s ms', $templates, self::MAX_TEMPLATES, $metrics['twigTime'] ?? 0),
            ];
        }

        return $issues;
    }

    // The first few offenders behind a count, appended to its message - the whole list would drown the report, and fixing the first ones usually removes the rest
    private function listed(array $items): string
    {
        if (!$items) {
            return '';
        }

        $shown = \array_slice($items, 0, self::MAX_LISTED_ITEMS);
        $remaining = \count($items) - \count($shown);

        return sprintf(': %s%s', implode(', ', array_map($this->excerpt(...), $shown)), $remaining > 0 ? sprintf(' (+%d)', $remaining) : '');
    }

    private function excerpt(string $text): string
    {
        $text = trim(preg_replace('/\s+/', ' ', $text));

        return mb_strlen($text) > self::SQL_EXCERPT_LENGTH ? mb_substr($text, 0, self::SQL_EXCERPT_LENGTH) . '…' : $text;
    }
}
