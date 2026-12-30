<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Service;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

// Parses rendered HTML with DOMDocument/DOMXPath for content-quality data, judging being ContentQualityHealthCheckProvider's job
class ContentQualityClient
{
    // Meta names carrying indexing directives, "googlebot" merged with "robots" since it excludes a page from Google just as well
    private const array ROBOTS_META_NAMES = ['robots', 'googlebot'];

    // A missing alt is an error; alt="" only counts when the image is not marked decorative nor in a link or button with an accessible name
    private const string DECORATIVE_IMAGE = 'ancestor-or-self::*[@aria-hidden="true"] or @role="presentation" or @role="none" or ancestor::*[self::a or self::button][@aria-label or @aria-labelledby or normalize-space() != ""]';

    // Link check verdicts; LINK_UNKNOWN differs from LINK_BROKEN, as timeouts or refused HEADs say nothing about the link itself
    public const LINK_OK = 'ok';
    public const LINK_BROKEN = 'broken';
    public const LINK_UNKNOWN = 'unknown';

    // Like LINK_UNKNOWN but the host said it filters or rate limits us, so no GET retry, which could get the server's IP blocked
    public const LINK_FILTERED = 'filtered';

    // Statuses about how the server treats this client (405/501, 403, 999, 429), always inconclusive; public so ContentQualityAnalyzer agrees
    public const INCONCLUSIVE_STATUSES = [403, 405, 429, 501, 999];

    // Temporary host failures, apart from INCONCLUSIVE_STATUSES so the site's own 503 stays red; a 500 is the page's own failure
    public const TRANSIENT_STATUSES = [408, 502, 503, 504];

    // Statuses of filtering or rate limiting (403/429/999), where no heavier GET is sent, unlike 405/501 which work fine in GET
    public const FILTERED_STATUSES = [403, 429, 999];

    public function __construct(
        private readonly HttpClientInterface $httpClient,
    ) {
    }

    // Fires the request without waiting, so callers can start all of them first and read them after, running concurrently
    public function request(string $url): ResponseInterface
    {
        return $this->httpClient->request('GET', $url, ['timeout' => 30, 'headers' => ['User-Agent' => HealthCheck::USER_AGENT]]);
    }

    // Waits for the response and returns title, description, h1, images without alt, social tags, canonical, robots and links, $url resolving the links
    public function read(ResponseInterface $response, string $url): array
    {
        $xpath = HtmlDocument::xpath($response->getContent());
        $host = parse_url($url, \PHP_URL_HOST);

        $description = trim((string) $xpath->query('//meta[@name="description"]/@content')->item(0)?->nodeValue);
        ['links' => $internalLinks, 'external' => $externalLinks, 'texts' => $linkTexts] = $this->extractInternalLinks($xpath, $url, $host);

        return [
            // Whitespace collapsed the same way a browser/crawler renders it - a <title> broken over three indented Twig lines is not a 40-character title
            'title' => trim(preg_replace('/\s+/', ' ', (string) $xpath->query('//title')->item(0)?->textContent)),
            // The description itself alongside hasDescription, since its length is checked too and "missing" and "too short" are two different things to tell the user
            'description' => $description,
            'hasDescription' => '' !== $description,
            // The h1 count matters, as several <h1> are valid HTML but announce several top-level subjects to a screen reader
            'h1Count' => $xpath->query('//h1')->length,
            'imagesWithoutAlt' => $this->extractImagesWithoutAlt($xpath),
            'socialTags' => $this->extractSocialTags($xpath),
            // The canonical url and noindex request decide whether this url is indexed; contradictions are judged by ContentQualityAnalyzer
            'canonical' => $this->extractCanonical($xpath, $url, $host),
            'robots' => $this->extractRobotsDirectives($xpath),
            'internalLinks' => $internalLinks,
            'externalLinks' => $externalLinks,
            'linkTexts' => $linkTexts,
        ];
    }

    // Convenience for a single-URL analysis - returns the same shape as read(), or throws on a network/API error
    public function analyze(string $url): array
    {
        return $this->read($this->request($url), $url);
    }

    // A HEAD request is enough to know if a link resolves
    public function requestLinkCheck(string $url): ResponseInterface
    {
        return $this->httpClient->request('HEAD', $url, ['timeout' => 15, 'headers' => ['User-Agent' => HealthCheck::USER_AGENT]]);
    }

    // Second pass for links HEAD didn't settle, as servers may answer 405/501 or 404 to HEAD on urls that work in GET
    public function requestLinkCheckFallback(string $url): ResponseInterface
    {
        return $this->httpClient->request('GET', $url, ['timeout' => 15, 'headers' => ['User-Agent' => HealthCheck::USER_AGENT]]);
    }

    // Only a conclusive >= 400 is broken; 401 is live, and failures, inconclusive or transient statuses are retried before calling it broken
    public function readLinkCheck(ResponseInterface $response): string
    {
        try {
            $status = $response->getStatusCode();
        } catch (\Throwable) {
            return self::LINK_UNKNOWN;
        }

        return match (true) {
            \in_array($status, self::FILTERED_STATUSES, true) => self::LINK_FILTERED,
            \in_array($status, [...self::INCONCLUSIVE_STATUSES, ...self::TRANSIENT_STATUSES], true) => self::LINK_UNKNOWN,
            Response::HTTP_UNAUTHORIZED === $status => self::LINK_OK,
            $status >= 400 => self::LINK_BROKEN,
            default => self::LINK_OK,
        };
    }

    // Single url check, HEAD then GET returning LINK_OK/BROKEN/UNKNOWN; filtered hosts are not retried, and the GET verdict wins on HEAD >= 400
    public function checkLink(string $url): string
    {
        $verdict = $this->readLinkCheckSafely(fn (): ResponseInterface => $this->requestLinkCheck($url));

        if (\in_array($verdict, [self::LINK_UNKNOWN, self::LINK_BROKEN], true)) {
            $verdict = $this->readLinkCheckSafely(fn (): ResponseInterface => $this->requestLinkCheckFallback($url));
        }

        return self::LINK_FILTERED === $verdict ? self::LINK_UNKNOWN : $verdict;
    }

    // True only on a conclusive LINK_BROKEN - an unreachable host is not reported as a broken link
    public function isLinkBroken(string $url): bool
    {
        return self::LINK_BROKEN === $this->checkLink($url);
    }

    private function readLinkCheckSafely(callable $request): string
    {
        try {
            return $this->readLinkCheck($request());
        } catch (\Throwable) {
            return self::LINK_UNKNOWN;
        }
    }

    // Each offending image's src, so the Health check panel lists them and PageBlockLocator traces their blocks; deduped as one alt text to write
    private function extractImagesWithoutAlt(\DOMXPath $xpath): array
    {
        $sources = [];

        foreach (HtmlDocument::elements($xpath, '//img[not(@alt) or (@alt="" and not(' . self::DECORATIVE_IMAGE . '))]') as $image) {
            $src = trim($image->getAttribute('src'));
            if ('' !== $src) {
                $sources[$src] = true;
            }
        }

        return array_keys($sources);
    }

    // Every og:* meta tag with a value, by lowercased name, read from "property" or "name"; an empty content counts as no tag
    private function extractSocialTags(\DOMXPath $xpath): array
    {
        $tags = [];

        foreach (HtmlDocument::elements($xpath, '//meta[@content][@property or @name]') as $meta) {
            $name = strtolower(trim($meta->getAttribute('property') ?: $meta->getAttribute('name')));
            $content = trim($meta->getAttribute('content'));
            if ('' !== $content && str_starts_with($name, 'og:')) {
                $tags[$name] ??= $content;
            }
        }

        return $tags;
    }

    // The page's declared canonical url, '' if none, resolved to absolute since it may be relative; rel matched case-insensitively, token by token
    private function extractCanonical(\DOMXPath $xpath, string $pageUrl, ?string $host): string
    {
        foreach (HtmlDocument::elements($xpath, '//link[@rel][@href]') as $link) {
            $tokens = preg_split('/\s+/', strtolower(trim($link->getAttribute('rel'))));
            if (\in_array('canonical', $tokens, true)) {
                return $this->absoluteLink(trim($link->getAttribute('href')), $pageUrl, $host) ?? '';
            }
        }

        return '';
    }

    // The page's indexing directives, lowercased, split and deduped across ROBOTS_META_NAMES; judging them is the caller's call
    private function extractRobotsDirectives(\DOMXPath $xpath): array
    {
        $directives = [];

        foreach (HtmlDocument::elements($xpath, '//meta[@name][@content]') as $meta) {
            if (!\in_array(strtolower(trim($meta->getAttribute('name'))), self::ROBOTS_META_NAMES, true)) {
                continue;
            }

            foreach (explode(',', strtolower($meta->getAttribute('content'))) as $directive) {
                $directive = trim($directive);
                if ('' !== $directive) {
                    $directives[$directive] = true;
                }
            }
        }

        return array_keys($directives);
    }

    // Absolute deduped same-host and external links kept apart, as their severity differs, with each link's first anchor text
    private function extractInternalLinks(\DOMXPath $xpath, string $pageUrl, ?string $host): array
    {
        $links = [];
        $external = [];
        $texts = [];

        foreach (HtmlDocument::elements($xpath, '//a[@href]') as $anchor) {
            $link = $this->absoluteLink(trim($anchor->getAttribute('href')), $pageUrl, $host);
            if (null === $link) {
                continue;
            }

            if (parse_url($link, \PHP_URL_HOST) === $host) {
                $links[$link] = true;
            } elseif (preg_match('#^https?://#i', $link)) {
                $external[$link] = true;
            } else {
                continue;
            }

            $texts[$link] ??= $this->anchorText($anchor);
        }

        return ['links' => array_keys($links), 'external' => array_keys($external), 'texts' => array_filter($texts)];
    }

    // The requestable url of an href, or null (empty, anchor, mailto:/tel:/javascript:); relative ones inherit the page's scheme or host
    private function absoluteLink(string $href, string $pageUrl, ?string $host): ?string
    {
        if ('' === $href || str_starts_with($href, '#') || preg_match('/^(mailto|tel|javascript):/i', $href)) {
            return null;
        }

        $scheme = parse_url($pageUrl, \PHP_URL_SCHEME);

        return match (true) {
            str_starts_with($href, '//') => $scheme . ':' . $href,
            str_starts_with($href, '/') => $scheme . '://' . $host . $href,
            default => $href,
        };
    }

    // An image-only link has no text of its own - its image's alt is the closest thing to a label, and an empty string when it has none either (filtered out by the caller)
    private function anchorText(\DOMNode $anchor): string
    {
        $text = trim(preg_replace('/\s+/', ' ', $anchor->textContent));
        if ('' !== $text) {
            return $text;
        }

        $image = new \DOMXPath($anchor->ownerDocument)->query('.//img[@alt]', $anchor)->item(0);

        return $image instanceof \DOMElement ? trim($image->getAttribute('alt')) : '';
    }
}
