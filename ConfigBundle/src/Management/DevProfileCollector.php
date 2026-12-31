<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Management;

use c975L\ConfigBundle\Service\HealthCheck;
use Symfony\Component\DependencyInjection\Attribute\When;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\HttpKernel\Profiler\Profile;
use Symfony\Component\HttpKernel\Profiler\Profiler;
use Symfony\Component\HttpKernel\TerminableInterface;
use Symfony\Component\VarDumper\Cloner\Data;
use Symfony\Contracts\Service\ResetInterface;

// Dev-only profiling of a local path through the kernel without HTTP, measuring local code and database
#[When('dev')]
class DevProfileCollector
{
    // Any host works, none of the collected data depends on it - https so a route requiring that scheme, or an app-level http-to-https redirect, doesn't answer a 301 instead of the page
    private const string BASE_URL = 'https://localhost';

    // DataCollectorTranslator::MESSAGE_MISSING, hardcoded so ConfigBundle doesn't require symfony/translation for it
    private const int TRANSLATION_MISSING = 1;

    // Transactions logged as queries are counted here and removed from duplicates so flushes do not look like n+1
    private const string TRANSACTION_START = '"START TRANSACTION"';
    private const array TRANSACTION_END = ['"COMMIT"', '"ROLLBACK"'];

    // A transaction holding none of these wrote nothing - it was opened around reads, or around nothing at all
    private const array WRITE_STATEMENTS = ['INSERT', 'UPDATE', 'DELETE', 'REPLACE'];

    // Ignores introspection by profiler tools, which would otherwise look like the page's n+1
    private const array INTROSPECTION_PATTERNS = ['/^SELECT\s+DATABASE\(\)/i', '/^SELECT\s+@@/i', '/^SHOW\s/i', '/^PRAGMA\s/i', '/^EXPLAIN\s/i', '/\binformation_schema\./i'];

    public function __construct(
        private readonly KernelInterface $kernel,
        private readonly ?Profiler $profiler,
        private readonly ResetInterface $servicesResetter,
    ) {
    }

    // Numbers for one path, ready for DevProfileAnalyzer - the keys a collector isn't installed for (no twig, no http client...) simply stay at 0
    public function collect(string $path, ?string $label = null): array
    {
        $metrics = [
            'path' => $path,
            'label' => $label,
            'statusCode' => 0,
            'error' => null,
            'queries' => 0,
            'duplicateQueries' => 0,
            'worstDuplicateQuery' => null,
            'transactions' => 0,
            'emptyTransactions' => 0,
            'queryTime' => 0.0,
            'deprecations' => 0,
            'deprecationMessages' => [],
            'logErrors' => 0,
            'missingTranslations' => 0,
            'missingTranslationKeys' => [],
            'fallbackTranslations' => 0,
            'templates' => 0,
            'twigTime' => 0.0,
            'cacheHits' => 0,
            'cacheMisses' => 0,
            'cacheWrites' => 0,
            'httpRequests' => 0,
            'duration' => 0.0,
            'memory' => 0,
        ];

        // Null on a dev environment set up without symfony/profiler-pack: there's nothing to measure, and saying so beats a page reported as clean
        if (null === $this->profiler) {
            $metrics['error'] = 'Le profiler n\'est pas disponible - installez symfony/profiler-pack pour profiler les pages.';

            return $metrics;
        }

        // Request::create() announces an English browser, which a multilingual site sends from every bare url to its "/en/..." one: announcing none, the page is read in the language it is written in
        $request = Request::create(self::BASE_URL . $path);
        $request->headers->remove('Accept-Language');

        // Announced as our own probe, so RateLimitListener lets the run through: a few dozen pages in a few seconds is exactly the burst it refuses, and every page past the sixtieth would be reported as a 429
        $request->headers->set('User-Agent', HealthCheck::USER_AGENT);
        $this->profiler->enable();

        try {
            $response = $this->kernel->handle($request);
        } catch (\Throwable $e) {
            // The kernel itself failed, reported as its own row without aborting the run
            $this->reset();
            $metrics['error'] = $e->getMessage();

            return $metrics;
        }

        // Profile is stored on terminate and read back, as KernelBrowser::getProfile() does
        if ($this->kernel instanceof TerminableInterface) {
            $this->kernel->terminate($request, $response);
        }

        $metrics['statusCode'] = $response->getStatusCode();

        // Null when the app runs with framework.profiler.collect: false and something re-disabled the profiler after enable() - the status code alone is still worth reporting
        $profile = $this->profiler->loadProfileFromResponse($response);
        if (null !== $profile) {
            $metrics = array_merge($metrics, $this->readCollectors($profile));
        }

        $this->reset();

        return $metrics;
    }

    // Every collected number, collector by collector - the ones an app doesn't have (no doctrine, no twig, no http client) simply keep their default
    private function readCollectors(Profile $profile): array
    {
        $totals = $this->read($profile, 'cache', 'getTotals', []);
        $queriesByConnection = $this->read($profile, 'db', 'getQueries', []);

        return [
            'queries' => max(0, $this->read($profile, 'db', 'getQueryCount', 0) - $this->countIntrospection($queriesByConnection)),
            'queryTime' => round((float) $this->read($profile, 'db', 'getTime', 0.0), 1),
            'deprecations' => $this->read($profile, 'logger', 'countDeprecations', 0),
            'logErrors' => $this->read($profile, 'logger', 'countErrors', 0),
            'deprecationMessages' => $this->readDeprecationMessages($this->read($profile, 'logger', 'getProcessedLogs', [])),
            'missingTranslations' => $this->read($profile, 'translation', 'getCountMissings', 0),
            'fallbackTranslations' => $this->read($profile, 'translation', 'getCountFallbacks', 0),
            'missingTranslationKeys' => $this->readMissingTranslationKeys($this->read($profile, 'translation', 'getMessages', [])),
            'templates' => $this->read($profile, 'twig', 'getTemplateCount', 0),
            'twigTime' => round((float) $this->read($profile, 'twig', 'getTime', 0.0), 1),
            'cacheHits' => $totals['hits'] ?? 0,
            'cacheMisses' => $totals['misses'] ?? 0,
            'cacheWrites' => $totals['writes'] ?? 0,
            'httpRequests' => $this->read($profile, 'http_client', 'getRequestCount', 0),
            'duration' => round((float) $this->read($profile, 'time', 'getDuration', 0.0), 1),
            'memory' => $this->read($profile, 'memory', 'getMemory', 0),
        ] + $this->readDuplicateQueries($this->read($profile, 'db', 'getGroupedQueries', []))
          + $this->readTransactions($queriesByConnection);
    }

    // Accessors via method_exists() so ConfigBundle needs no optional collector package and renames do not fatal
    private function read(Profile $profile, string $collector, string $method, mixed $default): mixed
    {
        if (!$profile->hasCollector($collector)) {
            return $default;
        }

        $instance = $profile->getCollector($collector);

        return method_exists($instance, $method) ? $instance->{$method}() : $default;
    }

    // Same sql repeated signals n+1, counting extra runs and keeping the worst offender
    private function readDuplicateQueries(array $groupedQueries): array
    {
        $duplicates = 0;
        $worst = null;

        foreach ($groupedQueries as $queries) {
            foreach ($queries as $query) {
                $count = $query['count'] ?? 1;
                $sql = (string) ($query['sql'] ?? '');
                // Transactions are counted on their own (see readTransactions()), and neither a repeated transaction nor the profiler's own introspection is what an n+1 means
                if ($count < 2 || $this->isTransactionStatement($sql) || $this->isIntrospection($sql)) {
                    continue;
                }

                $duplicates += $count - 1;
                if (null === $worst || $count > $worst['count']) {
                    $worst = ['sql' => $sql, 'count' => $count];
                }
            }
        }

        return ['duplicateQueries' => $duplicates, 'worstDuplicateQuery' => $worst];
    }

    // Counts transactions and empty ones from getQueries(), since grouping by sql loses the sequence
    private function readTransactions(array $queriesByConnection): array
    {
        $transactions = 0;
        $empty = 0;

        foreach ($queriesByConnection as $queries) {
            $open = false;
            $wrote = false;

            foreach ($queries as $query) {
                $sql = trim((string) ($query['sql'] ?? ''));

                if (self::TRANSACTION_START === $sql) {
                    ++$transactions;
                    $open = true;
                    $wrote = false;
                    continue;
                }

                if (\in_array($sql, self::TRANSACTION_END, true)) {
                    if ($open && !$wrote) {
                        ++$empty;
                    }
                    $open = false;
                    continue;
                }

                $wrote = $wrote || ($open && $this->isWrite($sql));
            }
        }

        return ['transactions' => $transactions, 'emptyTransactions' => $empty];
    }

    // The profiler-side introspection queries, taken back out of the page's query count
    private function countIntrospection(array $queriesByConnection): int
    {
        $count = 0;
        foreach ($queriesByConnection as $queries) {
            foreach ($queries as $query) {
                $count += $this->isIntrospection((string) ($query['sql'] ?? '')) ? 1 : 0;
            }
        }

        return $count;
    }

    private function isIntrospection(string $sql): bool
    {
        $sql = trim($sql);

        return array_any(self::INTROSPECTION_PATTERNS, fn ($pattern) => 1 === preg_match($pattern, $sql));
    }

    private function isTransactionStatement(string $sql): bool
    {
        $sql = trim($sql);

        return self::TRANSACTION_START === $sql || \in_array($sql, self::TRANSACTION_END, true);
    }

    private function isWrite(string $sql): bool
    {
        return array_any(self::WRITE_STATEMENTS, fn ($statement) => str_starts_with(strtoupper(ltrim($sql)), $statement));
    }

    // Distinct deprecation messages, the same one usually being triggered on every call site of the deprecated code
    private function readDeprecationMessages(array $logs): array
    {
        $messages = [];
        foreach ($logs as $log) {
            if ('deprecation' !== ($log['type'] ?? null)) {
                continue;
            }

            $messages[] = (string) $log['message'];
        }

        return array_values(array_unique($messages));
    }

    // Missing translation keys, getValue(true) turning stored VarDumper Data back into arrays
    private function readMissingTranslationKeys(array | Data $messages): array
    {
        if ($messages instanceof Data) {
            $messages = $messages->getValue(true);
        }

        $keys = [];
        foreach ($messages as $message) {
            if (self::TRANSLATION_MISSING !== ($message['state'] ?? null)) {
                continue;
            }

            $keys[] = sprintf('%s (%s)', $message['id'] ?? '', $message['domain'] ?? '');
        }

        return array_values(array_unique($keys));
    }

    // Resets collectors, query log and traceable cache and http client, else paths carry previous numbers
    private function reset(): void
    {
        $this->servicesResetter->reset();
    }
}
