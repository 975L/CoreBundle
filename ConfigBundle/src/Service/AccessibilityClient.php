<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Service;

use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

// Reads rendered HTML for what RGAA 4.1 can settle from markup with no false positive; judging findings is AccessibilityHealthCheckProvider's job
class AccessibilityClient
{
    // Samples kept per finding, as the offending pattern repeats and the count beside them still shows how wide it spreads
    public const int MAX_OFFENCES = 10;

    // A link with no accessible name (text, aria-label, title, image alt, svg title), except hidden and untabbable duplicates of a named link
    private const string LINK_WITHOUT_NAME = '//a[@href][not(@aria-hidden="true" and @tabindex="-1")][not(normalize-space(.))][not(normalize-space(@aria-label))][not(@aria-labelledby)][not(normalize-space(@title))][not(.//img[normalize-space(@alt)])][not(.//*[local-name()="svg"]/*[local-name()="title"][normalize-space(.)])]';

    // The form fields carrying a label of their own. Buttons are left out - their name is their own content or value, which criterion 11.9 covers - and so are hidden fields, which nothing announces
    private const string FORM_FIELD = '//input[not(@type) or not(contains("|hidden|submit|reset|button|image|", concat("|", translate(@type, "ABCDEFGHIJKLMNOPQRSTUVWXYZ", "abcdefghijklmnopqrstuvwxyz"), "|")))] | //select | //textarea';

    // A table with rows but no header of either form of criterion 5.6; only a doubt, since layout tables legitimately have none
    private const string TABLE_WITHOUT_HEADERS = '//table[.//tr][not(.//th)][not(.//*[@role="columnheader" or @role="rowheader"])]';

    // Well-formed language subtag for criterion 8.4, which says nothing about whether it is the right one for the page
    private const string LANGUAGE_CODE = '/^[a-z]{2,3}(-[a-z0-9]{2,8})*$/i';

    public function __construct(
        private readonly HttpClientInterface $httpClient,
    ) {
    }

    // Fires the request and returns at once, so callers checking many urls let HttpClient run them concurrently
    public function request(string $url): ResponseInterface
    {
        return $this->httpClient->request('GET', $url, ['timeout' => 30, 'headers' => ['User-Agent' => HealthCheck::USER_AGENT]]);
    }

    // Blocks until the given in-flight response completes and reads it.
    /** @return array{language: string, languageIsWellFormed: bool, framesWithoutTitle: list<string>, linksWithoutName: list<string>, fieldsWithoutLabel: list<string>, headingJumps: list<string>, hasMainLandmark: bool, tablesWithoutHeaders: int} */
    public function read(ResponseInterface $response): array
    {
        $xpath = HtmlDocument::xpath($response->getContent());
        $language = trim((string) $xpath->query('//html/@lang')->item(0)?->nodeValue);

        return [
            'language' => $language,
            'languageIsWellFormed' => '' !== $language && 1 === preg_match(self::LANGUAGE_CODE, $language),
            'framesWithoutTitle' => $this->describe($xpath, '//iframe[not(normalize-space(@title))] | //frame[not(normalize-space(@title))]', 'src'),
            'linksWithoutName' => $this->describe($xpath, self::LINK_WITHOUT_NAME, 'href'),
            'fieldsWithoutLabel' => $this->extractFieldsWithoutLabel($xpath),
            'headingJumps' => $this->extractHeadingJumps($xpath),
            'hasMainLandmark' => $xpath->query('//main | //*[@role="main"]')->length > 0,
            'tablesWithoutHeaders' => $xpath->query(self::TABLE_WITHOUT_HEADERS)->length,
        ];
    }

    // Convenience for a single url - the same shape as read(), or throws on a network error
    public function analyze(string $url): array
    {
        return $this->read($this->request($url));
    }

    // Fields nothing names, per criterion 11.1; <label for> is checked separately as XPath 1.0 cannot compare to the tested node
    private function extractFieldsWithoutLabel(\DOMXPath $xpath): array
    {
        $labelled = [];
        foreach (HtmlDocument::elements($xpath, '//label[normalize-space(@for)]') as $label) {
            $labelled[$label->getAttribute('for')] = true;
        }

        $offences = [];
        foreach (HtmlDocument::elements($xpath, self::FORM_FIELD) as $field) {
            $id = $field->getAttribute('id');
            if (isset($labelled[$id]) && '' !== $id) {
                continue;
            }

            if ('' !== trim($field->getAttribute('aria-label')) || '' !== trim($field->getAttribute('aria-labelledby')) || '' !== trim($field->getAttribute('title'))) {
                continue;
            }

            // A field wrapped in its own <label> is labelled without needing a "for" at all, and is the shape Symfony's form themes produce for a checkbox
            if (null !== $xpath->query('ancestor::label', $field)->item(0)) {
                continue;
            }

            $offences[] = $this->name($field, 'name');
        }

        return \array_slice(array_values(array_unique($offences)), 0, self::MAX_OFFENCES);
    }

    // Heading levels skipped downwards (criterion 9.1), <hx> only, ignoring role="heading" to avoid false jumps; going back up is fine
    private function extractHeadingJumps(\DOMXPath $xpath): array
    {
        $jumps = [];
        $previous = 0;

        foreach (HtmlDocument::elements($xpath, '//h1 | //h2 | //h3 | //h4 | //h5 | //h6') as $heading) {
            $level = (int) substr($heading->nodeName, 1);

            if (0 !== $previous && $level > $previous + 1) {
                $jumps[] = sprintf('<h%d> → <h%d>', $previous, $level);
            }

            $previous = $level;
        }

        return \array_slice(array_values(array_unique($jumps)), 0, self::MAX_OFFENCES);
    }

    // Names each offending element by its best identifying attribute, deduped since a repeated unlabelled icon link is one fix
    private function describe(\DOMXPath $xpath, string $expression, string $attribute): array
    {
        $offences = [];
        foreach (HtmlDocument::elements($xpath, $expression) as $element) {
            $offences[] = $this->name($element, $attribute);
        }

        return \array_slice(array_values(array_unique($offences)), 0, self::MAX_OFFENCES);
    }

    // "<a href=\"/contact\">" rather than the element's whole markup - enough to find it in a template, short enough to sit in a json column and in a report line
    private function name(\DOMElement $element, string $attribute): string
    {
        $value = trim($element->getAttribute($attribute));

        return '' === $value ? '<' . $element->nodeName . '>' : sprintf('<%s %s="%s">', $element->nodeName, $attribute, $value);
    }
}
