<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Management;

use c975L\ConfigBundle\Management\ConfigGuidedProjectProvider;
use c975L\ConfigBundle\Security\Voter\BackOfficeAccessVoter;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ConfigBundle\Service\SiteLocales;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGeneratorInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class ConfigGuidedProjectProviderTest extends TestCase
{
    private function createAdminUrlGenerator(): AdminUrlGeneratorInterface
    {
        $generator = $this->createStub(AdminUrlGeneratorInterface::class);
        $generator->method('unsetAll')->willReturnSelf();
        $generator->method('setController')->willReturnSelf();
        $generator->method('setAction')->willReturnSelf();
        $generator->method('generateUrl')->willReturn('/management/config');

        return $generator;
    }

    private function createUrlGenerator(array &$routes = []): UrlGeneratorInterface
    {
        $generator = $this->createStub(UrlGeneratorInterface::class);
        $generator->method('generate')->willReturnCallback(
            static function (string $route) use (&$routes): string {
                $routes[] = $route;

                return '/management/' . $route;
            }
        );

        return $generator;
    }

    // Multilingual unless told otherwise, so every step the provider can walk is there for the assertions below to read
    private function createProvider(array &$routes = [], bool $multilingual = true): ConfigGuidedProjectProvider
    {
        // Answers each role key with itself, so a project's own gate is readable back in the assertions
        $configService = $this->createStub(ConfigServiceInterface::class);
        $configService->method('get')->willReturnArgument(0);

        return new ConfigGuidedProjectProvider($this->createAdminUrlGenerator(), $configService, $this->createUrlGenerator($routes), new SiteLocales($multilingual ? ['fr', 'en'] : [], 'fr'));
    }

    // The "translate" button of the list, drawn only on a setting a language can change, where the edit button may have opened any
    public function testTheSettingsProjectSaysHowASettingIsWrittenInAnotherLanguage(): void
    {
        $this->assertContains('label.guided_step_config_settings_translate', $this->settingsStepLabels());
        $this->assertSame('.action-translate', $this->settingsStep('label.guided_step_config_settings_translate')['highlight']);
    }

    // Read from the list the save returns to, so the button it points at is on the screen the visitor is standing on
    public function testTheTranslateStepIsWalkedRightAfterTheSettingIsSaved(): void
    {
        $this->assertSame(
            ['label.guided_step_config_settings_value', 'label.guided_step_config_settings_save', 'label.guided_step_config_settings_translate'],
            \array_slice($this->settingsStepLabels(), 3, 3),
        );
    }

    // The one effect this screen never shows: a "system" entry answering the visitor rather than the administrator reading it. Last on purpose, and on both kinds of site - it names no entry and points at nothing, so no tab of any language decides whether it is walked
    public function testTheSettingsProjectClosesOnWhatReachesTheVisitor(): void
    {
        foreach ([true, false] as $multilingual) {
            $labels = $this->settingsStepLabels($multilingual);
            $this->assertSame('label.guided_step_config_settings_visitor', end($labels));
        }

        $step = $this->settingsStep('label.guided_step_config_settings_visitor');
        $this->assertArrayNotHasKey('url', $step);
        $this->assertArrayNotHasKey('highlight', $step);
    }

    // On a site declaring a single language no "translate" button is ever drawn, and the step walking it is not offered
    public function testASingleLanguageSiteWalksNoLanguageStep(): void
    {
        $labels = $this->settingsStepLabels(false);

        $this->assertNotContains('label.guided_step_config_settings_translate', $labels);
        $this->assertContains('label.guided_step_config_settings_save', $labels);
    }

    // One step of the "config-settings" project, by its label
    /** @return array<string, mixed> */
    private function settingsStep(string $label): array
    {
        foreach ($this->settingsSteps() as $step) {
            if ($label === $step['label']) {
                return $step;
            }
        }

        self::fail(sprintf('The "config-settings" guided project walks no "%s" step.', $label));
    }

    /**
     * @return list<string>
     */
    private function settingsStepLabels(bool $multilingual = true): array
    {
        return array_column($this->settingsSteps($multilingual), 'label');
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function settingsSteps(bool $multilingual = true): array
    {
        $routes = [];
        foreach ($this->createProvider($routes, $multilingual)->getGuidedProjects() as $project) {
            if ('config-settings' === $project['slug']) {
                return $project['steps'];
            }
        }

        self::fail('The "config-settings" guided project was not found.');
    }

    // The 1000 block GuidedProjectProviderInterface reserves this bundle, at the step of 10 it states
    public function testGetGuidedProjectsOpensTheOrderSequence(): void
    {
        $projects = $this->createProvider()->getGuidedProjects();

        $this->assertSame(
            ['config-settings', 'config-health-check', 'config-maintenance', 'config-login-code', 'config-registration', 'config-not-found', 'config-redirect', 'config-url-metadata', 'config-seo', 'config-user-role', 'config-user-approve', 'config-invitation', 'config-user-anonymize', 'config-role-preview', 'config-agent-token', 'config-messenger-failed', 'config-content-export', 'config-content-import', 'config-activity-log', 'config-prune'],
            array_column($projects, 'slug')
        );
        // 1040 rather than a value after 1050: the missing pages are walked to the redirects, the screen the url metadata has nothing to do with. 1035 and 1038 keep the login code and the registration beside the maintenance, the three dashboard toggles, and 1055 the SEO tiles beside the url metadata
        $this->assertSame([1010, 1020, 1030, 1035, 1038, 1040, 1045, 1050, 1055, 1060, 1062, 1063, 1065, 1070, 1075, 1080, 1085, 1090, 1095, 1100], array_column($projects, 'order'));
    }

    // A project is offered on a dashboard a contributor now reaches, so one walking an admin screen has to say so or its very first step answers a 403
    public function testEveryProjectIsGatedByTheRoleItsOwnScreenNeeds(): void
    {
        $roles = [];
        foreach ($this->createProvider()->getGuidedProjects() as $project) {
            $roles[$project['slug']] = $project['role'] ?? null;
        }

        $this->assertSame(
            [
                'config-settings' => 'site-role-admin',
                'config-health-check' => 'site-role-admin',
                'config-maintenance' => 'site-role-admin',
                'config-login-code' => 'site-role-admin',
                'config-registration' => 'site-role-admin',
                // The three whose screens answer an editor (see NotFoundCrudController, RedirectCrudController, UrlMetadataCrudController)
                'config-not-found' => 'site-role-editor',
                'config-redirect' => 'site-role-editor',
                'config-url-metadata' => 'site-role-editor',
                // The bar the three SEO tiles it walks declare
                'config-seo' => 'ROLE_SUPER_ADMIN',
                'config-user-role' => 'site-role-admin',
                'config-user-approve' => 'site-role-admin',
                'config-invitation' => 'site-role-admin',
                'config-user-anonymize' => 'site-role-admin',
                // Every account on the back-office floor has a level below its own to look through
                'config-role-preview' => null,
                // Each account makes its own tokens (see AgentTokenCrudController)
                'config-agent-token' => BackOfficeAccessVoter::ACCESS,
                // The screen opens to an admin, its buttons to a super admin alone (see MessengerFailedController)
                'config-messenger-failed' => 'ROLE_SUPER_ADMIN',
                // The bar the dashboard tile it walks declares
                'config-content-export' => 'site-role-admin',
                // Screens a super admin alone opens (see ContentImportController, ConfigPruneController)
                'config-content-import' => 'ROLE_SUPER_ADMIN',
                'config-activity-log' => 'site-role-admin',
                'config-prune' => 'ROLE_SUPER_ADMIN',
            ],
            $roles,
        );
    }

    public function testEverySlugIsPrefixedWithTheBundleName(): void
    {
        foreach ($this->createProvider()->getGuidedProjects() as $project) {
            $this->assertStringStartsWith('config-', $project['slug'], 'A slug is unique across every bundle contributing projects');
        }
    }

    public function testEveryProjectCarriesTheConfigTranslationDomainAndSteps(): void
    {
        foreach ($this->createProvider()->getGuidedProjects() as $project) {
            $this->assertSame('config', $project['translation_domain']);
            $this->assertNotEmpty($project['steps']);
        }
    }

    public function testNoStepSetsBothUrlAndHighlight(): void
    {
        foreach ($this->createProvider()->getGuidedProjects() as $project) {
            foreach ($project['steps'] as $index => $step) {
                $this->assertFalse(
                    isset($step['url']) && isset($step['highlight']),
                    sprintf('Step %d of "%s" sets both url and highlight', $index, $project['slug'])
                );
            }
        }
    }

    // EasyAdmin renders a button as `action-<actionName>`, so a highlight guessing at the name (`.action-save`) points at nothing
    public function testEveryHighlightedActionIsAnEasyAdminOne(): void
    {
        $actions = $this->easyAdminActionNames();

        foreach ($this->createProvider()->getGuidedProjects() as $project) {
            foreach ($project['steps'] as $index => $step) {
                if (!isset($step['highlight']) || !preg_match('/^\.action-(\w+)$/', $step['highlight'], $matches)) {
                    continue;
                }

                $this->assertContains(
                    $matches[1],
                    $actions,
                    sprintf('Step %d of "%s" highlights an action EasyAdmin does not render', $index, $project['slug'])
                );
            }
        }
    }

    // EasyAdmin's own actions, plus the ones this bundle's controllers declare themselves: ActionFactory names a button "action-" . the action's name either way, so a custom action is just as legitimate a target as a built-in one - what stays caught is a name no one declares at all
    private function easyAdminActionNames(): array
    {
        $constants = new \ReflectionClass(Action::class)->getConstants();

        $names = array_values(array_filter(
            $constants,
            static fn (string $name): bool => !str_starts_with($name, 'TYPE_'),
            ARRAY_FILTER_USE_KEY
        ));

        foreach (glob(\dirname(__DIR__, 2) . '/src/Controller/Management/*.php') ?: [] as $controller) {
            preg_match_all("/Action::new\(\s*'([^']+)'/", file_get_contents($controller) ?: '', $matches);
            $names = [...$names, ...$matches[1]];
        }

        return $names;
    }

    // Only the opening step leaves the screen, everything after it walking the one the user has been sent to
    public function testOnlyTheFirstStepOfEachProjectCarriesAnUrl(): void
    {
        foreach ($this->createProvider()->getGuidedProjects() as $project) {
            $steps = $project['steps'];

            $this->assertArrayHasKey('url', $steps[0], sprintf('Project "%s" does not open on a screen', $project['slug']));

            foreach (array_slice($steps, 1) as $index => $step) {
                $this->assertArrayNotHasKey('url', $step, sprintf('Step %d of "%s" leaves the screen again', $index + 1, $project['slug']));
            }
        }
    }

    public function testTheRouteBasedProjectsOpenOnTheirOwnScreen(): void
    {
        $routes = [];
        $this->createProvider($routes)->getGuidedProjects();

        $this->assertSame(['management_health_check_index', 'management', 'management', 'management', 'management', 'management', 'management_config_messenger_failed', 'management', 'management_content_import_index', 'management_config_prune_index'], $routes);
    }

    // A label or description with no translation reads as its own key in the panel
    public function testEveryLabelAndDescriptionIsTranslated(): void
    {
        $translated = $this->translatedKeys();

        foreach ($this->createProvider()->getGuidedProjects() as $project) {
            foreach ([$project, ...$project['steps']] as $item) {
                $this->assertContains($item['label'], $translated);
                if (isset($item['description'])) {
                    $this->assertContains($item['description'], $translated);
                }
            }
        }
    }

    private function translatedKeys(): array
    {
        $xliff = new \DOMDocument();
        $xliff->load(\dirname(__DIR__, 2) . '/translations/config.fr.xlf');

        $keys = [];
        foreach ($xliff->getElementsByTagName('source') as $source) {
            $keys[] = $source->textContent;
        }

        return $keys;
    }
}
