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
use c975L\ConfigBundle\Service\SiteLocales;
use c975L\UiBundle\Service\LegalModelCatalog;
use c975L\UiBundle\Service\LegalModelPlaceholders;
use c975L\UiBundle\Service\LegalModelRenderer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Translation\IdentityTranslator;
use Twig\Environment;
use Twig\Extra\Intl\IntlExtension;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFilter;
use Twig\TwigFunction;

// Checks shipped templates: customizations key on "data-legal-id", so missing, duplicated or locale-diverging ids lose client work
class LegalModelTemplatesTest extends TestCase
{
    private const array LOCALES = ['fr', 'en', 'es', 'it', 'no', 'pt', 'sv', 'nl', 'de', 'fi', 'da', 'pl', 'el', 'cs', 'hu', 'ro', 'sk', 'bg', 'hr', 'sl', 'et', 'lv', 'lt', 'is'];

    // The provider each connector is stubbed with, whose own paragraph (models/france/providers/<kind>-<slug>) the model includes
    private const array PROVIDERS = [
        'captcha' => ['slug' => 'recaptcha', 'name' => 'Google reCAPTCHA'],
        'analytics' => ['slug' => 'matomo', 'name' => 'Matomo', 'settings' => ['url' => 'https://stats.example.com', 'id' => '1']],
        'map' => ['slug' => 'google'],
        'age-verification' => ['slug' => 'gocam', 'name' => 'go.cam'],
    ];

    private const array MEASURES = ['https', 'csp', 'backup', 'offsite-backup', 'observatory'];

    // Shared, so the legal_var() binding below and the renderer switch marker mode on the same instance
    private ?LegalModelPlaceholders $placeholders = null;

    public static function models(): iterable
    {
        foreach (new LegalModelCatalog()->all() as $model) {
            yield $model => [$model];
        }
    }

    #[DataProvider('models')]
    public function testEverySectionAndSubSectionCarriesAnIdentifier(string $model): void
    {
        foreach (self::LOCALES as $locale) {
            $html = self::read($model, $locale);

            $this->assertSame(
                substr_count($html, '<section'),
                preg_match_all('/<section data-legal-id="[^"]+"/', $html),
                sprintf('%s.%s: a <section> carries no data-legal-id', $model, $locale),
            );
            $this->assertSame(
                substr_count($html, '<h3'),
                preg_match_all('/<h3 data-legal-id="[^"]+"/', $html),
                sprintf('%s.%s: an <h3> carries no data-legal-id', $model, $locale),
            );
        }
    }

    #[DataProvider('models')]
    public function testIdentifiersAreUniqueWithinAModel(string $model): void
    {
        foreach (self::LOCALES as $locale) {
            $ids = self::identifiers($model, $locale);

            $this->assertSame(
                array_values(array_unique($ids)),
                $ids,
                sprintf('%s.%s: duplicate data-legal-id', $model, $locale),
            );
        }
    }

    // A delta stored while browsing in French must still apply when the same page is served in Spanish
    #[DataProvider('models')]
    public function testIdentifiersAreIdenticalAcrossLocales(string $model): void
    {
        $reference = self::identifiers($model, LegalModelCatalog::FALLBACK_LOCALE);

        foreach (self::LOCALES as $locale) {
            $this->assertSame($reference, self::identifiers($model, $locale), sprintf('%s.%s diverges', $model, $locale));
        }
    }

    // Sub-sections are dotted under the section they belong to, which is what scopes a hide or a reorder
    #[DataProvider('models')]
    public function testSubSectionIdentifiersAreNestedUnderAnExistingSection(string $model): void
    {
        $ids = self::identifiers($model, LegalModelCatalog::FALLBACK_LOCALE);
        $parents = array_map(
            static fn (string $id): string => substr($id, 0, (int) strpos($id, '.')),
            array_filter($ids, static fn (string $id): bool => str_contains($id, '.')),
        );

        $this->assertSame(
            [],
            array_values(array_diff($parents, $ids)),
            sprintf('%s: sub-section nested under a section that does not exist', $model),
        );
    }

    // Site identity stays a %marker% so rewritten sections do not freeze the old name; config() only drives {% if %}
    #[DataProvider('models')]
    public function testIdentityValuesAreEmittedAsPlaceholders(string $model): void
    {
        foreach (self::LOCALES as $locale) {
            preg_match_all("/\{\{ config\('([a-z0-9-]+)'\)/", self::read($model, $locale), $matches);

            $this->assertSame(
                [],
                array_values(array_diff($matches[1], ['site-other-cookies', 'site-other-copyright'])),
                sprintf('%s.%s prints a config() value that should go through legal_var()', $model, $locale),
            );
        }
    }

    // End to end on the real templates, not a stand-in: every shipped model must parse into the units the customization screen lists, and a delta must apply to them
    #[DataProvider('models')]
    public function testShippedModelsRenderAndCustomize(string $model): void
    {
        $renderer = $this->renderer();

        foreach (self::LOCALES as $locale) {
            $units = $renderer->units($model, $locale);
            $ids = array_column($units, 'id');

            // A subset, not an equality: the sections wrapped in {% if config(...) %} (other cookies, other copyrights, owner) only exist once the site filled that value in, and nothing is set here
            $this->assertSame(
                array_values(array_intersect(self::identifiers($model, $locale), $ids)),
                $ids,
                sprintf('%s.%s: units do not match the template order', $model, $locale),
            );

            $first = $units[0]['id'];
            $html = $renderer->render($model, '2026-01-01', [
                'hidden' => [$first],
                'overrides' => [$locale => [$units[1]['id'] => ['content' => '<p>Ours</p>']]],
            ], $locale);

            $this->assertStringNotContainsString(sprintf('data-legal-id="%s"', $first), $html);
            $this->assertStringContainsString('<p>Ours</p>', $html);
            $this->assertStringNotContainsString('%site-name%', $html);
        }
    }

    // A plain {% include %} with no post-processing must read as finished text, not %site-name%
    #[DataProvider('models')]
    public function testAModelIncludedDirectlyPrintsNoMarker(string $model): void
    {
        $html = $this->twig()->render(
            sprintf('@c975LUi/models/%s.%s.html.twig', $model, LegalModelCatalog::FALLBACK_LOCALE),
            ['latestUpdate' => '2026-01-01'],
        );

        $this->assertStringNotContainsString('%site-', $html, sprintf('%s leaks a marker when included directly', $model));

        // The cookies policy is the one model that never names the site, so only the others can be checked for the resolved value itself
        if (str_contains(self::read($model, LegalModelCatalog::FALLBACK_LOCALE), "legal_var('site-name')")) {
            $this->assertStringContainsString('Acme', $html);
        }
    }

    // A provider shipping no paragraph of its own is still named, by the generic one, rather than leaving the policy silent on where the data goes
    public function testACaptchaProviderWithoutItsOwnParagraphGetsTheGenericOne(): void
    {
        foreach (self::LOCALES as $locale) {
            $html = $this->twig(['slug' => 'other', 'name' => 'Other Captcha'])->render(
                sprintf('@c975LUi/models/france/privacy-policy.%s.html.twig', $locale),
                ['latestUpdate' => '2026-01-01'],
            );

            $this->assertStringContainsString('data-legal-id="third-parties.captcha"', $html);
            $this->assertStringContainsString('Other Captcha', $html);
            $this->assertStringNotContainsString('third-parties.recaptcha', $html);
        }
    }

    // Every third party a page hands the visitor's data to is named: the age verification service loaded on display, and the tile server a Leaflet map draws from
    public function testTheAgeVerificationServiceAndTheTileServerAreNamed(): void
    {
        foreach (self::LOCALES as $locale) {
            $html = $this->twig(map: ['provider' => 'leaflet', 'usable' => true])->render(
                sprintf('@c975LUi/models/france/privacy-policy.%s.html.twig', $locale),
                ['latestUpdate' => '2026-01-01'],
            );

            $this->assertStringContainsString('data-legal-id="third-parties.age-verification"', $html);
            $this->assertStringContainsString('data-legal-id="third-parties.openstreetmap"', $html);
            $this->assertStringNotContainsString('third-parties.google-maps', $html);
        }
    }

    // The paragraph is included with "ignore missing": one forgotten would leave the policy silent about where the maps come from
    public function testOpenFreeMapIsNamedWithTheServerItFallsBackOn(): void
    {
        foreach (self::LOCALES as $locale) {
            $html = $this->twig(map: ['provider' => 'openfreemap', 'usable' => true])->render(
                sprintf('@c975LUi/models/france/privacy-policy.%s.html.twig', $locale),
                ['latestUpdate' => '2026-01-01'],
            );

            $this->assertStringContainsString('data-legal-id="third-parties.openfreemap"', $html);
            $this->assertStringContainsString('https://openfreemap.org/privacy/', $html);
            $this->assertStringContainsString('https://osmfoundation.org/wiki/Privacy_Policy', $html);
        }
    }

    // What the site keeps of a device signing in by fingerprint is said as soon as it offers it, and never on a site that does not
    public function testThePasskeysAreDescribedOnlyWhereTheyAreOffered(): void
    {
        foreach (self::LOCALES as $locale) {
            $template = sprintf('@c975LUi/models/france/privacy-policy.%s.html.twig', $locale);

            $this->assertStringContainsString('data-legal-id="passkeys"', $this->twig()->render($template, ['latestUpdate' => '2026-01-01']));
            $this->assertStringNotContainsString('data-legal-id="passkeys"', $this->twig(passkeys: false)->render($template, ['latestUpdate' => '2026-01-01']));
        }
    }

    // The legal notice block is cached whoever renders it first: a member's view would list the pages kept for members to every anonymous visitor after them
    public function testTheLegalNoticeListsOnlyPublicPages(): void
    {
        $legalPages = [
            ['slug' => 'privacy', 'title' => 'Public page', 'membersOnly' => false],
            ['slug' => 'members', 'title' => 'Members page', 'membersOnly' => true],
        ];

        foreach (self::LOCALES as $locale) {
            $html = $this->twig(legalPages: $legalPages)->render(
                sprintf('@c975LUi/models/france/legal-notice.%s.html.twig', $locale),
                ['latestUpdate' => '2026-01-01'],
            );

            $this->assertStringContainsString('Translated Public page', $html);
            $this->assertStringNotContainsString('Members page', $html);
        }
    }

    // The page is the one place saying what is in place: without it the policy keeps its sentence and links to nothing, and a members' page is never named to a visitor
    public function testThePrivacyPolicyLeadsToThePublicDataSecurityPage(): void
    {
        $link = '<a href="/">';
        foreach (self::LOCALES as $locale) {
            $template = sprintf('@c975LUi/models/france/privacy-policy.%s.html.twig', $locale);
            $public = $this->twig(legalPages: [['slug' => 'data-security', 'title' => 'Security', 'membersOnly' => false]])->render($template, ['latestUpdate' => '2026-01-01']);
            $members = $this->twig(legalPages: [['slug' => 'data-security', 'title' => 'Security', 'membersOnly' => true]])->render($template, ['latestUpdate' => '2026-01-01']);

            $this->assertStringContainsString($link, $public);
            $this->assertStringNotContainsString($link, $members);
        }
    }

    // A measure nothing recorded is not claimed, and the page never promises more than it can
    public function testTheDataSecurityPageOnlyStatesTheMeasuresSeenInPlace(): void
    {
        foreach (self::LOCALES as $locale) {
            $template = sprintf('@c975LUi/models/france/data-security.%s.html.twig', $locale);
            $context = ['latestUpdate' => null];
            $bare = $this->twig(measures: [])->render($template, $context);

            preg_match_all('/data-legal-id="([^"]+)"/', $bare, $matches);
            $this->assertSame(['principle', 'passwords', 'updates', 'report'], $matches[1]);
            $this->assertStringContainsString('label.latest_update', $bare);
            $this->assertStringNotContainsString('data-legal-id="connection.content-policy"', $this->twig(measures: ['https'])->render($template, $context));
            $this->assertStringContainsString('data-legal-id="independent-scan"', $this->twig(measures: ['observatory'])->render($template, $context));
        }
    }

    // The address security.txt gives, not the contact one the other legal pages print
    public function testTheDataSecurityPageGivesTheSecurityAddress(): void
    {
        foreach (self::LOCALES as $locale) {
            $template = self::read('france/data-security', $locale);

            $this->assertStringContainsString("{{ legal_var('site-security-email') }}", $template);
            $this->assertStringNotContainsString("legal_var('site-contact-email')", $template);
        }
    }

    // Whatever the markup of a model, its translations open on the notice, ahead of a section the site placed first
    public function testEveryTranslationOpensOnTheNotice(): void
    {
        $customization = ['positions' => ['extra-1' => -1], 'extra' => [['id' => 'extra-1', 'parent' => '', 'title' => ['fr' => 'Added'], 'content' => ['fr' => '<div>Added</div>']]]];

        foreach ((new LegalModelCatalog())->all() as $model) {
            foreach (self::LOCALES as $locale) {
                $html = $this->renderer()->render($model, null, $customization, $locale);

                $this->assertSame('fr' === $locale ? 0 : 1, substr_count($html, 'text.legal_translation_notice'), $model . ' ' . $locale);
                $this->assertGreaterThan((int) strpos($html, 'text.legal_translation_notice'), strpos($html, 'Added'), $model . ' ' . $locale);
            }
        }
    }

    private function renderer(): LegalModelRenderer
    {
        return new LegalModelRenderer($this->twig(), $this->placeholders(), new LegalModelCatalog(), new IdentityTranslator(), new SiteLocales(['fr', 'en'], 'fr'));
    }

    // The models' own Twig environment, with the handful of things they call that come from the app stubbed down to what the markup needs
    private function twig(array $captchaProvider = self::PROVIDERS['captcha'], array $legalPages = [], array $map = ['provider' => 'google', 'usable' => true], bool $passkeys = true, array $measures = self::MEASURES): Environment
    {
        $placeholders = $this->placeholders();

        $loader = new FilesystemLoader();
        $loader->addPath(\dirname(__DIR__, 2) . '/templates', 'c975LUi');

        $twig = new Environment($loader);
        $twig->addExtension(new IntlExtension());
        $twig->addFunction(new TwigFunction('legal_var', $placeholders->value(...), ['is_safe' => ['html']]));
        // A site holding accounts, which renders the fullest privacy policy there is: what a site without them drops is a subset of these units
        $twig->addFunction(new TwigFunction('config', static fn (string $slug): mixed => 'site-has-accounts' === $slug ? true : null));
        // On, so the site search section the privacy policy holds is rendered and customized with the rest
        $twig->addFunction(new TwigFunction('ai_search_configured', static fn (): bool => true));
        // Every third-party provider used, so the "third-parties" section and all its units render
        $twig->addFunction(new TwigFunction('captcha_provider', static fn (): array => $captchaProvider));
        $twig->addFunction(new TwigFunction('analytics_provider', static fn (): array => self::PROVIDERS['analytics']));
        $twig->addFunction(new TwigFunction('age_verification_provider', static fn (): array => self::PROVIDERS['age-verification']));
        $twig->addFunction(new TwigFunction('oauth_login_providers', static fn (): array => [['name' => 'Google']]));
        $twig->addFunction(new TwigFunction('passkeys_enabled', static fn (): bool => $passkeys));
        $twig->addFunction(new TwigFunction('ui_map_settings', static fn (): array => $map));
        // Every measure in place, so all the units of the data security page render
        $twig->addFunction(new TwigFunction('security_measure', static fn (string $measure): bool => \in_array($measure, $measures, true)));
        $twig->addFunction(new TwigFunction('site_legal_pages', static fn (): array => $legalPages));
        // Marks the title as read through the translation, a raw one showing the writing language to every reader
        $twig->addFunction(new TwigFunction('page_title', static fn (array $page): string => 'Translated ' . $page['title']));
        $twig->addFunction(new TwigFunction('path', static fn (): string => '/'));
        $twig->addFilter(new TwigFilter('trans', static fn (string $key): string => $key));

        return $twig;
    }

    private function placeholders(): LegalModelPlaceholders
    {
        $config = $this->createStub(ConfigServiceInterface::class);
        $config->method('get')->willReturnCallback(
            static fn (string $slug): ?string => 'site-name' === $slug ? 'Acme' : null
        );

        return $this->placeholders ??= new LegalModelPlaceholders($config);
    }

    // The model as rendered reads it, each provider paragraph it includes inlined for the stubbed provider, and a paragraph captured into a variable read where it is printed
    private static function read(string $model, string $locale): string
    {
        $source = (string) file_get_contents(sprintf('%s/templates/models/%s.%s.html.twig', \dirname(__DIR__, 2), $model, $locale));
        $source = (string) preg_replace_callback(
            "/\\{% include \\[?'@c975LUi\\/models\\/(france\\/providers\\/)([a-z-]+?)-' ~ [a-zA-Z]+\\.(?:slug|provider).*?%\\}/",
            static fn (array $match): string => (string) file_get_contents(sprintf('%s/templates/models/%s%s-%s.%s.html.twig', \dirname(__DIR__, 2), $match[1], $match[2], self::PROVIDERS[$match[2]]['slug'], $locale)),
            $source,
        );

        preg_match_all('/\{% set (\w+) %\}(.*?)\{% endset %\}/s', $source, $captures, \PREG_SET_ORDER);
        foreach ($captures as [$capture, $name, $content]) {
            $source = str_replace([$capture, '{{ ' . $name . ' }}'], ['', $content], $source);
        }

        return $source;
    }

    private static function identifiers(string $model, string $locale): array
    {
        preg_match_all('/data-legal-id="([^"]+)"/', self::read($model, $locale), $matches);

        return $matches[1];
    }
}
