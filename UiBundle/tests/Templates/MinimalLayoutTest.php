<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Templates;

use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

// This layout serves Config+Ui sites with satellite bundles, so each assertion locks an essential like favicon, theme, cookie banner
class MinimalLayoutTest extends TestCase
{
    private function layout(): string
    {
        return (string) file_get_contents(\dirname(__DIR__, 2) . '/templates/layout.html.twig');
    }

    // The editable theme reaches pages via compiled custom properties and this attribute, the only part the template carries
    public function testTheThemeModeDrivesTheDataThemeAttribute(): void
    {
        $this->assertMatchesRegularExpression(
            '/<html[^>]*\{% if config\(\'theme-mode\'\) in \[\'light\', \'dark\'\] %\} data-theme="\{\{ config\(\'theme-mode\'\) \}\}"/',
            $this->layout()
        );
    }

    // The site graphics are Media rows carrying a role (see SiteGraphicCrudController) - a site with no favicon at all is the single most visible thing this layout used to be missing
    public function testTheSiteGraphicsAreRendered(): void
    {
        $layout = $this->layout();

        foreach (['favicon', 'apple-touch-icon', 'og-image', 'logo'] as $role) {
            $this->assertStringContainsString(\sprintf("site_media('%s')", $role), $layout, $role . ' is never read');
        }

        $this->assertStringContainsString('<link rel="icon"', $layout);
        $this->assertStringContainsString('<link rel="apple-touch-icon"', $layout);
        $this->assertStringContainsString('<meta property="og:image"', $layout);
    }

    // The site's name only follows a title short enough to keep it, a search engine cutting past 65 characters
    public function testTheSiteNameIsAppendedOnlyWithinTheTitleLength(): void
    {
        $this->assertStringContainsString("siteName and (pageTitle ~ ' - ' ~ siteName)|length <= 65 ? pageTitle ~ ' - ' ~ siteName : pageTitle", $this->layout());
    }

    // Without these a link shared on a social network renders as a bare url
    public function testTheShareTagsAreRendered(): void
    {
        $layout = $this->layout();

        foreach (['og:title', 'og:type', 'og:site_name', 'og:url'] as $tag) {
            $this->assertStringContainsString('property="' . $tag . '"', $layout, $tag . ' is missing');
        }

        $this->assertStringContainsString('<link rel="canonical"', $layout);
    }

    // A share read out rather than displayed has only this to go on, and the media library already holds it as a column - the template that set the image itself says it under "ogImageAlt"
    public function testTheShareImageStatesWhatItShows(): void
    {
        $layout = $this->layout();

        $this->assertStringContainsString('<meta property="og:image:alt"', $layout);
        $this->assertStringContainsString('ogImageAlt', $layout);
        $this->assertStringContainsString('ogImageMedia.alt', $layout);
    }

    // A network reading them keeps the thumbnail's room before the file loads - written only for a media holding both, a guessed size being worse than none
    public function testTheShareImageStatesItsDimensionsWhenTheyAreKnown(): void
    {
        $layout = $this->layout();

        $this->assertStringContainsString('<meta property="og:image:width" content="{{ ogImageMedia.intrinsicWidth }}">', $layout);
        $this->assertStringContainsString('<meta property="og:image:height" content="{{ ogImageMedia.intrinsicHeight }}">', $layout);
        $this->assertStringContainsString('ogImageMedia is not null and ogImageMedia.intrinsicWidth and ogImageMedia.intrinsicHeight', $layout);
    }

    // The three fallbacks are picked as medias and turned into an url once, so the alt and the dimensions above are read off whichever one won
    public function testTheShareImageFallbackChainKeepsTheMediaItPicked(): void
    {
        $layout = $this->layout();

        $this->assertSame(1, substr_count($layout, "{% set ogImage = absolute_url(asset('/' ~ ogImageMedia.filename))"), 'the url is written once for the whole chain');
        $this->assertLessThan(
            strpos($layout, "site_media('og-image')"),
            strpos($layout, 'urlMetadata.ogImage is not null'),
            'an url describing itself must win over the site-wide default'
        );
    }

    // Template summaries often come from rich text, so they are stripped like SiteBundle's layout does, then cut on a word to search engine length
    public function testTheSummaryIsReducedToPlainTextInTheMetas(): void
    {
        $layout = $this->layout();

        $this->assertStringContainsString('summarySocialNetwork|plain_text|excerpt(160 - pageSuffix|length)', $layout);
        $this->assertStringContainsString('<meta name="description" content="{{ metaDescription }}">', $layout);
        $this->assertStringContainsString('<meta property="og:description" content="{{ metaDescription }}">', $layout);
    }

    // A GDPR banner is not something a shop-only site may go without - the component carries its own enabled/disabled guard, so the layout only has to render it
    public function testTheCookieBannerIsRendered(): void
    {
        $this->assertStringContainsString('<twig:c975LUi:Cookie:Consent />', $this->layout());
        $this->assertStringNotContainsString("config('site-enable-cookie-consent')", $this->layout(), 'the guard belongs to the component, not here');
    }

    // Audience measurement is no more tied to having pages than the banner above is - the component carries its own guard too, so the layout only has to render it
    public function testTheAnalyticsSnippetIsRendered(): void
    {
        $this->assertStringContainsString('<twig:c975LUi:Analytics:Tracker />', $this->layout());
        // Read once and once only, by the preconnect below: the snippet's own guard belongs to the component, not to whoever renders it
        $this->assertSame(1, substr_count($this->layout(), 'analytics_provider()'), 'the guard belongs to the component, not here');
    }

    // Preconnects to the third-party snippet host, except when it is this host or tracking is off with the instance url still filled
    public function testTheAnalyticsOriginIsPreconnected(): void
    {
        $layout = $this->layout();

        $this->assertStringContainsString('<link rel="preconnect" href="{{ preconnectUrl }}">', $layout);
        $this->assertStringContainsString('analyticsOrigin != app.request.getSchemeAndHttpHost()', $layout);
        $this->assertStringContainsString('{% set analyticsOrigin = analyticsProvider ? analyticsProvider.origin : null %}', $layout, 'the preconnect must follow the very switch that decides whether the snippet is rendered, on the url it trims');
        $this->assertLessThan(
            strpos($layout, 'bundle_stylesheets()'),
            strpos($layout, 'analyticsOrigin'),
            'a preconnect emitted after the stylesheets has nothing left to save'
        );
    }

    // The @font-face rules live inside the compiled stylesheets, so the preloads have to come before them
    public function testTheFontsArePreloadedBeforeTheStylesheets(): void
    {
        $layout = $this->layout();

        $this->assertLessThan(
            strpos($layout, 'bundle_stylesheets()'),
            strpos($layout, 'font_preloads()'),
            'font preloads must be emitted before the stylesheets carrying the @font-face rules'
        );
    }

    // Same default as SiteBundle's own layout: "status_code" is only ever set by Symfony's error renderer, and an error page rendered here would otherwise invite search engines to index it
    public function testAnErrorPageIsNotIndexable(): void
    {
        $layout = $this->layout();

        $this->assertSame(
            1,
            preg_match('/<meta name="robots" content="(\{\{.*?\}\})">/', $layout, $matches),
            'The robots meta tag is no longer written as a single expression, this test can no longer read it.'
        );

        $twig = new Environment(new ArrayLoader(['robots' => $matches[1]]));

        $this->assertSame('index, follow', $twig->render('robots', []));
        $this->assertSame('noindex, follow', $twig->render('robots', ['status_code' => 404]));
    }

    // A nonce disables 'unsafe-inline', so style-src is nonced on all pages or none, else inline styles break only on pages with a <style>
    public function testStyleSrcIsNoncedOnEveryPage(): void
    {
        $layout = $this->layout();

        $this->assertMatchesRegularExpression("/\{% set \w+ = csp_nonce\('style'\) %\}/", $layout, 'The layout no longer nonces style-src, so it is nonced only on the pages rendering an inline style element.');
        $this->assertLessThan(strpos($layout, '</head>'), strpos($layout, "csp_nonce('style')"), 'The style nonce is called after the head, where the stylesheets it governs have already been linked.');
    }

    // csp_nonce() is NelmioSecurityBundle's, merely suggested, so Config+Ui apps got "Unknown csp_nonce function" on every page; locks the fix
    public function testTheCspNonceProviderIsARealDependency(): void
    {
        $this->assertStringContainsString('csp_nonce(', $this->layout(), 'this test no longer guards anything');

        // The package root, three levels up: this bundle ships inside c975l/core-bundle and no longer has a composer.json of its own
        $composer = json_decode((string) file_get_contents(\dirname(__DIR__, 3) . '/composer.json'), true);

        $this->assertArrayHasKey('nelmio/security-bundle', $composer['require']);
    }
}
