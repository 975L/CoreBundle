<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Service;

use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ConfigBundle\Service\ConfigTranslator;
use c975L\ConfigBundle\Service\SecurityMeasures;

// The site's identity inside a legal model. The models read it through the legal_var() Twig function, which normally resolves it on the spot - so a model rendered any way at all, a block or a plain {% include %} in an app's own template, reads correctly with no post-processing.
//
// Under withMarkers() it writes %site-name% instead. Only unit extraction needs that (see LegalModelRenderer::units()): the customization screen has to show the marker for the client to keep using it in their own wording, and a unit's fingerprint must not move just because the site was renamed.
// LegalModelRenderer::render() then substitutes what is left over the finished document, which is what keeps a section the client rewrote resolving its config values instead of freezing them.
//
// Deliberately NOT a general "any config slug" mechanism: only the keys below are substitutable, so a stored
// %some-other-key% stays inert text and no back-office text can read a config value the models never showed.
class LegalModelPlaceholders
{
    // Value printed as-is, HTML-escaped
    private const string ESCAPE = 'escape';
    // Value is rich text authored in ConfigBundle, printed unescaped
    private const string RAW = 'raw';
    // Same, with newlines turned into <br> (multi-line postal addresses)
    private const string RAW_NL2BR = 'raw_nl2br';
    // A number of days, read the way AiSiteSearch::retentionDays() applies it
    private const string RETENTION_DAYS = 'retention_days';
    // Not a setting: read from the last scan of the Observatory (see SecurityMeasures)
    private const string OBSERVATORY = 'observatory';

    private const array VARS = [
        'site-name' => self::ESCAPE,
        'site-owner' => self::RAW,
        'site-address' => self::RAW_NL2BR,
        'site-director' => self::ESCAPE,
        'site-director-location' => self::ESCAPE,
        'site-contact-email' => self::ESCAPE,
        // Where a flaw is reported, the contact address standing in while it is empty (see read())
        'site-security-email' => self::ESCAPE,
        'site-contact-phone' => self::ESCAPE,
        'site-producer' => self::RAW,
        'site-hosting-provider' => self::RAW_NL2BR,
        'site-dpo' => self::ESCAPE,
        // The consumer mediator a seller must name (L612-1 of the French consumer code), which the terms of sale state
        'site-consumer-mediator' => self::RAW_NL2BR,
        // How long the site search keeps a question, which the privacy policy states
        'ui-ai-assistant-site-retention-days' => self::RETENTION_DAYS,
        // What the data security page prints of that scan, the report being a link showing its own address, which reads the same in every language
        'observatory-grade' => self::OBSERVATORY,
        'observatory-date' => self::OBSERVATORY,
        'observatory-report' => self::OBSERVATORY,
    ];

    // Set only for the duration of one withMarkers() call, which never spans a request boundary
    private bool $markerMode = false;

    // The language the document being rendered is written in, set only for the duration of one inLocale() call; null reads the visitor's
    private ?string $locale = null;

    // The last two are optional so a model renders the typed values where neither the language layer nor the health checks are wired, as in a unit test
    public function __construct(
        private readonly ConfigServiceInterface $configService,
        private readonly ?ConfigTranslator $configTranslator = null,
        private readonly ?SecurityMeasures $securityMeasures = null,
    ) {
    }

    // What legal_var() writes for a given slug - an unknown one yields nothing rather than leaking its name
    public function value(string $slug): string
    {
        if (!isset(self::VARS[$slug])) {
            return '';
        }

        return $this->markerMode
            ? '%' . $slug . '%'
            : $this->resolve($slug, $this->locale);
    }

    // Runs $render with the values read in the language of the document, which a PDF or an attachment does not share with the visitor
    public function inLocale(string $locale, callable $render): string
    {
        $previous = $this->locale;
        $this->locale = $locale;

        try {
            return $render();
        } finally {
            $this->locale = $previous;
        }
    }

    // Runs $render with the models writing markers rather than values
    public function withMarkers(callable $render): string
    {
        $this->markerMode = true;

        try {
            return $render();
        } finally {
            $this->markerMode = false;
        }
    }

    // Every substitutable slug, listed to the client on the customization screen
    public function slugs(): array
    {
        return array_keys(self::VARS);
    }

    // Replaces every known marker by its current config value. Runs on the finished document, bundle text and client-authored overrides alike
    public function substitute(string $html, ?string $locale = null): string
    {
        $map = [];
        foreach (array_keys(self::VARS) as $slug) {
            if (str_contains($html, '%' . $slug . '%')) {
                $map['%' . $slug . '%'] = $this->resolve($slug, $locale ?? $this->locale);
            }
        }

        return strtr($html, $map);
    }

    // What a marker stands for, in that language
    private function resolve(string $slug, ?string $locale): string
    {
        return self::OBSERVATORY === self::VARS[$slug]
            ? $this->observatory($slug, $locale)
            : $this->format($this->read($slug, $locale), self::VARS[$slug]);
    }

    // A part of the last scan, a dash while there is none so a sentence the site rewrote never states a grade it does not have
    private function observatory(string $slug, ?string $locale): string
    {
        $scan = $this->securityMeasures?->observatory();
        if (null === $scan) {
            return '-';
        }

        $report = htmlspecialchars($scan['report'], \ENT_QUOTES | \ENT_SUBSTITUTE, 'UTF-8');

        return match ($slug) {
            'observatory-date' => (string) \IntlDateFormatter::formatObject($scan['scannedAt'], [\IntlDateFormatter::LONG, \IntlDateFormatter::NONE], $locale),
            'observatory-report' => '<a href="' . $report . '">' . $report . '</a>',
            default => $scan['grade'],
        };
    }

    // A setting as that language says it, the typed value where it says nothing or where the setting holds no words (see ConfigTranslator::TRANSLATABLE)
    private function read(string $slug, ?string $locale): mixed
    {
        $value = $this->configService->get($slug);

        // The same address as the one security.txt gives (see SecurityTxtController)
        if ('site-security-email' === $slug && '' === trim((string) $value)) {
            $value = $this->configService->get('site-contact-email');
        }

        return null !== $this->configTranslator ? $this->configTranslator->value($slug, $value, $locale) : $value;
    }

    private function format(mixed $value, string $format): string
    {
        return match ($format) {
            self::RAW => (string) $value,
            self::RAW_NL2BR => nl2br((string) $value),
            self::RETENTION_DAYS => (string) AiSiteSearch::retentionDays($value),
            default => htmlspecialchars((string) $value, \ENT_QUOTES | \ENT_SUBSTITUTE, 'UTF-8'),
        };
    }
}
