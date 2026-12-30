<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Management;

use c975L\ConfigBundle\Entity\HealthCheckResult;
use c975L\ConfigBundle\Service\ContentQualityClient;
use c975L\ConfigBundle\Service\UrlStatusChecker;
use Symfony\Contracts\HttpClient\ResponseInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

// Content-quality checks of any url list, on rendered HTML only, with optional 'source' to link offences
class ContentQualityAnalyzer
{
    // Requests in flight at once, avoiding false timeouts from per-host caps and bounding memory
    public const int BATCH_SIZE = 4;

    // <title> window of 10 to 65 characters, past which results truncate, public for PageHealthCheckAdviceBuilder
    public const TITLE_MIN_LENGTH = 10;
    public const TITLE_MAX_LENGTH = 65;

    // Same for the meta description - under 50 characters says too little to earn a click, over 160 is cut off
    public const DESCRIPTION_MIN_LENGTH = 50;
    public const DESCRIPTION_MAX_LENGTH = 160;

    // Description field label used in advice so users find it, in 'config' domain and public for reuse
    public const DESCRIPTION_FIELD_LABEL = 'label.summary_social_network';

    // The directives that keep a url out of the results. "none" is the shorthand for "noindex, nofollow", and is honoured as such - a page carrying it is just as absent as one spelling it out
    public const NOINDEX_DIRECTIVES = ['noindex', 'none'];

    // Share tags a preview needs, og:url and og:type left out as nothing visible breaks
    public const REQUIRED_SOCIAL_TAGS = ['og:title', 'og:description', 'og:image'];

    public function __construct(
        private readonly ContentQualityClient $contentQualityClient,
        private readonly UrlStatusChecker $urlStatusChecker,
        private readonly ContentOffenceLocatorRegistry $offenceLocatorRegistry,
        private readonly TranslatorInterface $translator,
        private readonly ExternalLinkCheckSchedule $externalLinkCheckSchedule,
    ) {
    }

    // Each entry holds url, label, editUrl and source, the screen its offences link to; an optional 'indexable' turns the noindex check on
    public function analyze(array $entries): array
    {
        // Read before the http requests, which can outlast the database connection
        $externalLinkCheck = $this->externalLinkCheckSchedule->decide(array_column($entries, 'url'));

        $analyses = $this->analyzeUrls($entries);
        $brokenLinks = $this->checkBrokenLinks($analyses, $externalLinkCheck);

        return array_map(fn (array $entry) => $this->buildRow($entry, $brokenLinks, $externalLinkCheck['checkedAt']), $analyses);
    }

    // Fires a batch before reading, keeping failures as rows, keyed by position and ksort()ed to keep order
    private function analyzeUrls(array $entries): array
    {
        $analyses = [];
        foreach (array_chunk($entries, self::BATCH_SIZE, true) as $batch) {
            $pending = [];
            foreach ($batch as $index => $entry) {
                // HEAD first only for entries with a source, to report the status, declared urls getting it from the analysis
                if (null !== $entry['source']) {
                    $status = $this->urlStatusChecker->status($entry['url']);
                    if (null === $status || $status >= 400) {
                        $analyses[$index] = $entry + $this->failedEntry(null, $status);
                        continue;
                    }
                }

                try {
                    $pending[$index] = $entry + ['response' => $this->contentQualityClient->request($entry['url'])];
                } catch (\Throwable $e) {
                    $analyses[$index] = $entry + $this->failedEntry($e->getMessage(), null);
                }
            }

            foreach ($pending as $index => $entry) {
                // Response removed from the entry so batch bodies are not held for the whole run
                $response = $entry['response'];
                unset($entry['response']);

                try {
                    $analyses[$index] = $entry + [
                        'analysis' => $this->contentQualityClient->read($response, $entry['url']),
                        'error' => null,
                        'httpStatus' => null,
                        'redirect' => $this->describeRedirect($response, $entry['url']),
                    ];
                } catch (\Throwable $e) {
                    $analyses[$index] = $entry + $this->failedEntry($e->getMessage(), $this->failureStatus($response));
                }
            }
        }

        ksort($analyses);

        return array_values($analyses);
    }

    // Entry without analysis, carrying the answered status or the request error
    private function failedEntry(?string $error, ?int $status): array
    {
        return ['analysis' => null, 'error' => $error, 'httpStatus' => $status, 'redirect' => null];
    }

    // Redirects read from the analysis response info, since a sitemap url should answer 200 directly
    private function describeRedirect(ResponseInterface $response, string $url): ?array
    {
        $count = (int) $response->getInfo('redirect_count');
        if ($count < 1) {
            return null;
        }

        $finalUrl = (string) ($response->getInfo('url') ?? '');

        return ['count' => $count, 'finalUrl' => '' === $finalUrl ? $url : $finalUrl];
    }

    // HTTP status explaining a failed analysis, null for timeouts, DNS errors or a 200 that fails to parse
    private function failureStatus(ResponseInterface $response): ?int
    {
        try {
            $status = $response->getStatusCode();
        } catch (\Throwable) {
            return null;
        }

        return $status >= 400 ? $status : null;
    }

    // Checks each unique link once, HEAD then GET retry, reporting broken only if GET confirms >= 400
    private function checkBrokenLinks(array $analyses, array $externalLinkCheck): array
    {
        $internalLinks = [];
        $externalLinks = [];
        foreach ($analyses as $entry) {
            foreach ($entry['analysis']['internalLinks'] ?? [] as $link) {
                $internalLinks[$link] = true;
            }

            foreach ($entry['analysis']['externalLinks'] ?? [] as $link) {
                $externalLinks[$link] = true;
            }
        }

        // A link still unknown after both passes stays out of the broken list - a timeout of the run's own making says nothing about the link
        $broken = array_map(
            static fn (string $verdict): bool => ContentQualityClient::LINK_BROKEN === $verdict,
            $this->checkLinkGroup(array_keys($internalLinks), fn (array $links): array => array_chunk($links, self::BATCH_SIZE)),
        );

        // External links are called only on due runs, others reporting the last results
        if (!$externalLinkCheck['due']) {
            return $broken + $externalLinkCheck['broken'];
        }

        return $broken + array_map(
            static fn (string $verdict): bool => ContentQualityClient::LINK_BROKEN === $verdict,
            $this->checkLinkGroup(array_keys($externalLinks), fn (array $links): array => $this->batchesByHost($links)),
        );
    }

    // Checks a group HEAD then GET with the same batcher, not retrying LINK_FILTERED hosts
    private function checkLinkGroup(array $links, callable $batcher): array
    {
        $verdicts = $this->runLinkChecks($batcher($links), fn (string $link) => $this->contentQualityClient->requestLinkCheck($link));

        // Retries HEAD >= 400 with GET, since client-side routes like bsky.app/intent/compose answer 404 to HEAD
        $unsettled = array_keys(array_filter($verdicts, static fn (string $verdict): bool => \in_array($verdict, [ContentQualityClient::LINK_UNKNOWN, ContentQualityClient::LINK_BROKEN], true)));
        if ($unsettled) {
            $verdicts = array_replace($verdicts, $this->runLinkChecks($batcher($unsettled), fn (string $link) => $this->contentQualityClient->requestLinkCheckFallback($link)));
        }

        return $verdicts;
    }

    // Batches with one url per host, to avoid rate limits or IP blocks from hosts linked many times
    private function batchesByHost(array $links): array
    {
        $byHost = [];
        foreach ($links as $link) {
            $byHost[(string) parse_url($link, \PHP_URL_HOST)][] = $link;
        }

        $batches = [];
        while ($byHost) {
            $batch = [];
            foreach (array_keys($byHost) as $host) {
                $batch[] = array_shift($byHost[$host]);
                if (!$byHost[$host]) {
                    unset($byHost[$host]);
                }

                if (self::BATCH_SIZE === \count($batch)) {
                    break;
                }
            }

            $batches[] = $batch;
        }

        return $batches;
    }

    // Sends a whole batch before reading, request() throwing on malformed urls being inconclusive
    private function runLinkChecks(array $batches, callable $request): array
    {
        $verdicts = [];
        foreach ($batches as $batch) {
            $pending = [];
            foreach ($batch as $link) {
                try {
                    $pending[$link] = $request($link);
                } catch (\Throwable) {
                    $verdicts[$link] = ContentQualityClient::LINK_UNKNOWN;
                }
            }

            foreach ($pending as $link => $response) {
                $verdicts[$link] = $this->contentQualityClient->readLinkCheck($response);
            }
        }

        return $verdicts;
    }

    private function buildRow(array $entry, array $brokenLinks, string $externalLinksCheckedAt): array
    {
        if (null === $entry['analysis']) {
            return $this->buildFailedRow($entry);
        }

        $details = $this->buildDetails($entry, $brokenLinks, $externalLinksCheckedAt);
        $issues = array_merge($this->redirectIssue($details), $this->summarizeIssues($details));

        return [
            'url' => $entry['url'],
            'label' => $entry['label'],
            // Error for dead internal links or indexable urls with noindex, dead external links staying warnings
            'status' => match (true) {
                [] === $issues => HealthCheckResult::STATUS_OK,
                $details['noindex'], [] !== $details['brokenLinks'] => HealthCheckResult::STATUS_ERROR,
                default => HealthCheckResult::STATUS_WARNING,
            },
            'summary' => $issues ? implode(' · ', $issues) : $this->translator->trans('label.health_check_content_quality_ok', [], 'config'),
            // Persists flags and resolved title/description verdicts for PageHealthCheckAdviceBuilder
            'details' => $details,
            'editUrl' => $entry['editUrl'],
        ];
    }

    // An unreachable url is judged on its answer, so a sitemap 404 is a real defect, not skipped
    private function buildFailedRow(array $entry): array
    {
        $status = $entry['httpStatus'];

        // A warning rather than an error: the site answered correctly, the resource really was removed on purpose - what's left to fix is that something still declares it
        if (410 === $status) {
            return $this->failedRow($entry, HealthCheckResult::STATUS_WARNING, 'label.health_check_url_gone', []);
        }

        if (404 === $status) {
            return $this->failedRow($entry, HealthCheckResult::STATUS_ERROR, 'label.health_check_url_not_found', []);
        }

        // INCONCLUSIVE_STATUSES give a warning, not error or skip, since a WAF would turn every page red
        if (\in_array($status, ContentQualityClient::INCONCLUSIVE_STATUSES, true)) {
            return $this->failedRow($entry, HealthCheckResult::STATUS_WARNING, 'label.health_check_url_inconclusive', ['%status%' => $status]);
        }

        if (null !== $status) {
            return $this->failedRow($entry, HealthCheckResult::STATUS_ERROR, 'label.health_check_url_http_error', ['%status%' => $status]);
        }

        // No status, failed request or HEAD, is a warning rather than a verdict on the page
        return null !== $entry['error']
            ? HealthCheckErrorRow::build($this->translator, 'config', $entry['url'], $entry['label'], 'label.health_check_content_quality_call_failed', $entry['error'], $entry['editUrl'])
            : $this->failedRow($entry, HealthCheckResult::STATUS_WARNING, 'label.health_check_url_unreachable', []);
    }

    private function failedRow(array $entry, string $status, string $translationId, array $parameters): array
    {
        return [
            'url' => $entry['url'],
            'label' => $entry['label'],
            'status' => $status,
            'summary' => $this->translator->trans($translationId, $parameters, 'config'),
            'details' => [],
            'editUrl' => $entry['editUrl'],
        ];
    }

    // Everything found on one page, in the shape both summarizeIssues() and PageHealthCheckAdviceBuilder read
    private function buildDetails(array $entry, array $brokenLinks, string $externalLinksCheckedAt): array
    {
        $analysis = $entry['analysis'];
        $titleLength = mb_strlen($analysis['title'] ?? '');
        // A description that isn't there at all is reported as missing, not as too short - "add one" and "make it longer" are two different things to do
        $descriptionLength = mb_strlen($analysis['description'] ?? '');

        return [
            // Both read off the served page, since theme overrides replace the layout and the sitemap file may be stale
            'noindex' => $this->declaresNoindex($entry, $analysis),
            'canonicalIssue' => $this->canonicalIssue($entry, $analysis),
            'canonical' => $analysis['canonical'] ?? '',
            'titleIssue' => $this->lengthIssue($titleLength, self::TITLE_MIN_LENGTH, self::TITLE_MAX_LENGTH),
            'titleLength' => $titleLength,
            'hasDescription' => $analysis['hasDescription'],
            'descriptionIssue' => $analysis['hasDescription'] ? $this->lengthIssue($descriptionLength, self::DESCRIPTION_MIN_LENGTH, self::DESCRIPTION_MAX_LENGTH) : null,
            'descriptionLength' => $descriptionLength,
            'h1Count' => $analysis['h1Count'],
            'missingSocialTags' => $this->missingSocialTags($analysis),
            'imagesWithoutAlt' => $this->describeImages($entry['source'], $analysis['imagesWithoutAlt']),
            'brokenLinks' => $this->describeBrokenLinks($entry, $brokenLinks, 'internalLinks'),
            'brokenExternalLinks' => $this->describeBrokenLinks($entry, $brokenLinks, 'externalLinks'),
            // When those external links were last really called - carried by every row, including the ones only reporting a previous pass back (see ExternalLinkCheckSchedule)
            ExternalLinkCheckSchedule::CHECKED_AT_KEY => $externalLinksCheckedAt,
            // null when the url answered 200 directly, which is what a checked url is expected to do (see describeRedirect())
            'redirect' => $entry['redirect'],
        ];
    }

    // Whether a declared indexable url asks crawlers to drop it, which only crawlers would see
    private function declaresNoindex(array $entry, array $analysis): bool
    {
        return ($entry['indexable'] ?? false) && [] !== array_intersect(self::NOINDEX_DIRECTIVES, $analysis['robots'] ?? []);
    }

    // 'missing', 'mismatch' or null for the canonical against the served url, a wrong one handing the page away
    private function canonicalIssue(array $entry, array $analysis): ?string
    {
        $canonical = trim((string) ($analysis['canonical'] ?? ''));
        if ('' === $canonical) {
            return 'missing';
        }

        return $this->sameUrl($canonical, $entry['redirect']['finalUrl'] ?? $entry['url']) ? null : 'mismatch';
    }

    // Same page when ignoring scheme and host case and trailing slash, the root having both forms
    private function sameUrl(string $one, string $other): bool
    {
        return $this->normalizeUrl($one) === $this->normalizeUrl($other);
    }

    private function normalizeUrl(string $url): string
    {
        return preg_replace_callback('#^[a-z][a-z0-9+.-]*://[^/]+#i', static fn (array $matches): string => strtolower($matches[0]), rtrim(trim($url), '/'));
    }

    // Kept out of summarizeIssues() and listed first: a url that redirects is answered before any of its content is - and whatever that content is, it belongs to another url than the one declared here
    private function redirectIssue(array $details): array
    {
        $redirect = $details['redirect'] ?? null;

        return null === $redirect
            ? []
            : [$this->translator->trans('label.health_check_content_quality_redirects', ['%count%' => $redirect['count'], '%url%' => $redirect['finalUrl']], 'config')];
    }

    // Splits this page's broken links into internal and external by the analysis list they came from
    private function describeBrokenLinks(array $entry, array $brokenLinks, string $key): array
    {
        $analysis = $entry['analysis'];
        $broken = array_values(array_filter($analysis[$key] ?? [], static fn (string $link) => $brokenLinks[$link] ?? false));

        return $this->describeLinks($entry['source'], $broken, $analysis['linkTexts'] ?? []);
    }

    // One short clause per offence, joined into the row's summary - built from the same "details" the advice builder reads, so the two can never disagree on what was found
    private function summarizeIssues(array $details): array
    {
        $issues = [];
        // Listed before everything else: whether the page is in the results at all comes before how well it reads there - a title ten characters too long costs a few clicks, a noindex costs the url
        if ($details['noindex']) {
            $issues[] = $this->translator->trans('label.health_check_content_quality_noindex', [], 'config');
        }
        if ('missing' === $details['canonicalIssue']) {
            $issues[] = $this->translator->trans('label.health_check_content_quality_no_canonical', [], 'config');
        } elseif ('mismatch' === $details['canonicalIssue']) {
            $issues[] = $this->translator->trans('label.health_check_content_quality_canonical_mismatch', ['%url%' => $details['canonical']], 'config');
        }
        if ('missing' === $details['titleIssue']) {
            $issues[] = $this->translator->trans('label.health_check_content_quality_no_title', [], 'config');
        } elseif ('short' === $details['titleIssue']) {
            $issues[] = $this->translator->trans('label.health_check_content_quality_title_too_short', ['%length%' => $details['titleLength']], 'config');
        } elseif ('long' === $details['titleIssue']) {
            $issues[] = $this->translator->trans('label.health_check_content_quality_title_too_long', ['%length%' => $details['titleLength']], 'config');
        }
        // Named by the form's own label rather than "meta description": the clause is only useful if the user can tell which field to go and fill
        $descriptionField = ['%field%' => $this->translator->trans(self::DESCRIPTION_FIELD_LABEL, [], 'config')];
        if (!$details['hasDescription']) {
            $issues[] = $this->translator->trans('label.health_check_content_quality_no_description', $descriptionField, 'config');
        } elseif ('short' === $details['descriptionIssue']) {
            $issues[] = $this->translator->trans('label.health_check_content_quality_description_too_short', $descriptionField + ['%length%' => $details['descriptionLength']], 'config');
        } elseif ('long' === $details['descriptionIssue']) {
            $issues[] = $this->translator->trans('label.health_check_content_quality_description_too_long', $descriptionField + ['%length%' => $details['descriptionLength']], 'config');
        }
        // Several <h1> are only a warning, costing screen readers two top-level subjects
        if (0 === $details['h1Count']) {
            $issues[] = $this->translator->trans('label.health_check_content_quality_no_h1', [], 'config');
        } elseif ($details['h1Count'] > 1) {
            $issues[] = $this->translator->trans('label.health_check_content_quality_several_h1', ['%count%' => $details['h1Count']], 'config');
        }

        foreach (['missingSocialTags' => 'missing_social_tags', 'imagesWithoutAlt' => 'images_without_alt', 'brokenLinks' => 'broken_links', 'brokenExternalLinks' => 'broken_external_links'] as $key => $translationId) {
            if ($details[$key]) {
                $issues[] = $this->translator->trans('label.health_check_content_quality_' . $translationId, ['%count%' => \count($details[$key])], 'config');
            }
        }

        return $issues;
    }

    // Missing share tags, omitting those whose empty source field is already reported
    private function missingSocialTags(array $analysis): array
    {
        $missing = array_diff(self::REQUIRED_SOCIAL_TAGS, array_keys($analysis['socialTags'] ?? []));
        $reportedAsTheirOwnField = array_merge(
            '' === (string) ($analysis['title'] ?? '') ? ['og:title'] : [],
            $analysis['hasDescription'] ? [] : ['og:description'],
        );

        return array_values(array_diff($missing, $reportedAsTheirOwnField));
    }

    // 'missing'/'short'/'long', or null when the length sits inside the recommended window
    private function lengthIssue(int $length, int $min, int $max): ?string
    {
        return match (true) {
            0 === $length => 'missing',
            $length < $min => 'short',
            $length > $max => 'long',
            default => null,
        };
    }

    // Lists images with their fixing screen, unclaimed ones without a link
    private function describeImages(?object $source, array $sources): array
    {
        return array_map(function (string $src) use ($source): array {
            $origin = $this->offenceLocatorRegistry->locateImage($source, $src);

            return ['src' => $src, 'block' => $origin['label'] ?? null, 'editUrl' => $origin['editUrl'] ?? null];
        }, $sources);
    }

    // Same as describeImages(), plus the link's own anchor text - "Nos tarifs" says more about which link to fix than its url does
    private function describeLinks(?object $source, array $links, array $linkTexts): array
    {
        return array_map(function (string $link) use ($source, $linkTexts): array {
            $origin = $this->offenceLocatorRegistry->locateLink($source, $link);

            return ['url' => $link, 'text' => $linkTexts[$link] ?? null, 'block' => $origin['label'] ?? null, 'editUrl' => $origin['editUrl'] ?? null];
        }, $links);
    }
}
