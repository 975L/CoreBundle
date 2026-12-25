<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Service;

use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ConfigBundle\Service\ConfigTranslator;
use c975L\ConfigBundle\Service\SecurityMeasures;
use c975L\UiBundle\Service\AiSiteSearch;
use c975L\UiBundle\Service\LegalModelPlaceholders;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

class LegalModelPlaceholdersTest extends TestCase
{
    // The default: a model rendered any way at all, including a plain {% include %} in an app's own template, prints the value and never a marker
    public function testValueIsResolvedOnTheSpot(): void
    {
        $this->assertSame('Acme &amp; Co', $this->placeholders()->value('site-name'));
    }

    // An unknown slug must not even leak its own name into the page
    public function testUnknownSlugYieldsNothing(): void
    {
        $this->assertSame('', $this->placeholders()->value('site-secret'));
    }

    // The data security page and security.txt give the same address, the contact one while no other is set
    #[TestWith([null, 'contact@example.com'])]
    #[TestWith([' ', 'contact@example.com'])]
    #[TestWith(['security@example.org', 'security@example.org'])]
    public function testTheSecurityAddressFallsBackOnTheContactOne(?string $security, string $expected): void
    {
        $config = $this->createStub(ConfigServiceInterface::class);
        $config->method('get')->willReturnMap([['site-security-email', $security], ['site-contact-email', 'contact@example.com']]);

        $this->assertSame($expected, new LegalModelPlaceholders($config)->value('site-security-email'));
    }

    // Only unit extraction asks for markers, so the screen can show them and a fingerprint stays stable
    public function testMarkersAreWrittenOnlyInsideWithMarkers(): void
    {
        $placeholders = $this->placeholders();

        $this->assertSame('%site-name%', $placeholders->withMarkers(static fn (): string => $placeholders->value('site-name')));
        $this->assertSame('Acme &amp; Co', $placeholders->value('site-name'));
    }

    // A throwing render must not leave every later page printing markers
    public function testMarkerModeIsClearedEvenWhenTheRenderThrows(): void
    {
        $placeholders = $this->placeholders();

        try {
            $placeholders->withMarkers(static fn (): string => throw new \RuntimeException('boom'));
        } catch (\RuntimeException) {
        }

        $this->assertSame('Acme &amp; Co', $placeholders->value('site-name'));
    }

    public function testSubstitutionEscapesPlainValues(): void
    {
        $this->assertSame(
            '<p>Acme &amp; Co</p>',
            $this->placeholders()->substitute('<p>%site-name%</p>'),
        );
    }

    // Rich text authored in ConfigBundle keeps its markup, and a postal address keeps its line breaks
    public function testSubstitutionKeepsRichValuesAndBreaksAddresses(): void
    {
        $html = $this->placeholders()->substitute('<p>%site-owner%</p><p>%site-hosting-provider%</p>');

        $this->assertStringContainsString('<strong>Owner</strong>', $html);
        $this->assertStringContainsString("Host<br />\nCity", $html);
    }

    // The whole point of D: a client-authored override goes through the same substitution as bundle text
    public function testSubstitutionAppliesToAnyHtmlNotJustTheBundleTemplates(): void
    {
        $this->assertSame(
            '<p>Our own clause, at Acme &amp; Co</p>',
            $this->placeholders()->substitute('<p>Our own clause, at %site-name%</p>'),
        );
    }

    // A marker no model ever emits stays inert text rather than reading a config value it was never shown
    public function testUnknownMarkerIsLeftUntouched(): void
    {
        $this->assertSame('%site-secret%', $this->placeholders()->substitute('%site-secret%'));
    }

    // The seller's postal address the model withdrawal form asks for: written line by line, and left to the site rather than escaped away
    public function testSubstitutionBreaksTheSellerAddress(): void
    {
        $html = $this->placeholders()->substitute('<p>%site-address%</p>');

        $this->assertStringContainsString("Acme & Co<br />\n1 rue du Test", $html);
        $this->assertContains('site-address', $this->placeholders()->slugs());
    }

    // The consumer mediator the terms of sale name: the site's own wording, link included, line by line
    public function testSubstitutionKeepsTheMediatorLinkAndLines(): void
    {
        $html = $this->placeholders()->substitute('<li>%site-consumer-mediator%</li>');

        $this->assertStringContainsString("Mediator<br />\n<a href=\"https://mediator.example\">mediator.example</a>", $html);
        $this->assertContains('site-consumer-mediator', $this->placeholders()->slugs());
    }

    // The retention the privacy policy states is the one the purge applies, an empty entry reading as the default
    public function testAnEmptyRetentionPrintsTheDefaultThePurgeApplies(): void
    {
        $this->assertSame((string) AiSiteSearch::DEFAULT_RETENTION_DAYS, $this->placeholders()->value('ui-ai-assistant-site-retention-days'));
        $this->assertSame('<p>' . AiSiteSearch::DEFAULT_RETENTION_DAYS . '</p>', $this->placeholders()->substitute('<p>%ui-ai-assistant-site-retention-days%</p>'));
    }

    public function testSlugsAreListedForTheCustomizationScreen(): void
    {
        $this->assertContains('site-name', $this->placeholders()->slugs());
        $this->assertNotContains('site-secret', $this->placeholders()->slugs());
    }

    // A setting said in another language is printed in the language of the document, the visitor's one outside inLocale(), the typed value where nothing translates it
    public function testASettingIsReadInTheLanguageOfTheDocument(): void
    {
        $translator = $this->createStub(ConfigTranslator::class);
        $translator->method('value')->willReturnCallback(static fn (string $slug, mixed $value, ?string $locale): mixed => 'site-owner' === $slug && 'en' === $locale ? '<strong>Owner</strong>, a site published by' : $value);
        $placeholders = $this->placeholders($translator);

        $this->assertSame('<strong>Owner</strong>', $placeholders->value('site-owner'));
        $this->assertSame('<strong>Owner</strong>, a site published by', $placeholders->inLocale('en', static fn (): string => $placeholders->value('site-owner')));
        $this->assertSame('<strong>Owner</strong>, a site published by', $placeholders->substitute('%site-owner%', 'en'));
        $this->assertSame('Acme &amp; Co', $placeholders->inLocale('en', static fn (): string => $placeholders->value('site-name')));
        $this->assertSame('<strong>Owner</strong>', $placeholders->value('site-owner'));
    }

    // The scan is printed in the language of the document, and a rewritten sentence never states a grade the site does not have
    public function testTheLastScanIsPrintedInTheLanguageOfTheDocument(): void
    {
        $measures = $this->createStub(SecurityMeasures::class);
        $measures->method('observatory')->willReturn(['grade' => 'A+', 'scannedAt' => new \DateTimeImmutable('2026-12-25 12:00:00'), 'report' => 'https://example.com/?a=1&b=2']);
        $placeholders = new LegalModelPlaceholders($this->createStub(ConfigServiceInterface::class), null, $measures);

        $this->assertSame('A+, 25 décembre 2026', $placeholders->substitute('%observatory-grade%, %observatory-date%', 'fr'));
        $this->assertSame('December 25, 2026', $placeholders->inLocale('en', static fn (): string => $placeholders->value('observatory-date')));
        $this->assertSame('<a href="https://example.com/?a=1&amp;b=2">https://example.com/?a=1&amp;b=2</a>', $placeholders->value('observatory-report'));
        $this->assertSame('%observatory-grade%', $placeholders->withMarkers(static fn (): string => $placeholders->value('observatory-grade')));
        $this->assertSame('-', $this->placeholders()->value('observatory-grade'));
    }

    // Every other legal page would otherwise read the health checks for a marker it does not hold
    public function testTheScanIsNotReadForADocumentThatDoesNotPrintIt(): void
    {
        $measures = $this->createMock(SecurityMeasures::class);
        $measures->expects($this->never())->method('observatory');

        new LegalModelPlaceholders($this->createStub(ConfigServiceInterface::class), null, $measures)->substitute('<p>%site-name%</p>', 'fr');
    }

    private function placeholders(?ConfigTranslator $translator = null): LegalModelPlaceholders
    {
        $config = $this->createStub(ConfigServiceInterface::class);
        $config->method('get')->willReturnCallback(static fn (string $slug): ?string => match ($slug) {
            'site-name' => 'Acme & Co',
            'site-owner' => '<strong>Owner</strong>',
            'site-hosting-provider' => "Host\nCity",
            'site-address' => "Acme & Co\n1 rue du Test",
            'site-consumer-mediator' => "Mediator\n<a href=\"https://mediator.example\">mediator.example</a>",
            default => null,
        });

        return new LegalModelPlaceholders($config, $translator);
    }
}
