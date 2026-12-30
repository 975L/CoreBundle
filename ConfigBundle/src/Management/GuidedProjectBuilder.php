<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Management;

use EasyCorp\Bundle\EasyAdminBundle\Contracts\Router\AdminRouteGeneratorInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Contracts\Translation\TranslatorInterface;

// Merges guided projects by "order", resolving labels here since the JavaScript panel has no translator
class GuidedProjectBuilder
{
    // Narrations have their own domain, suffixed like the tour's in OnboardingStepBuilder, spoken and never drawn
    public const string NARRATION_DOMAIN_SUFFIX = '_narration';

    public function __construct(
        private readonly iterable $guidedProjectProviders,
        private readonly Security $security,
        private readonly TranslatorInterface $translator,
        /** @var iterable<TutorialFilmUrlProviderInterface> */
        private readonly iterable $tutorialFilmUrlProviders = [],
        private readonly ?AdminRouteGeneratorInterface $adminRouteGenerator = null,
    ) {
    }

    // All projects sorted by "order", dropping those whose role the user lacks
    public function getProjects(): array
    {
        $projects = array_filter($this->declaredProjects(), $this->isGrantedRoles(...));

        return array_map($this->buildProject(...), array_values($projects));
    }

    // Every project regardless of role, for documentation, each screen's security still applying
    public function getAllProjects(): array
    {
        return array_map($this->buildProject(...), $this->declaredProjects());
    }

    // Projects grouped by declaring bundle, the app under "", in sequence order
    /** @return array<string, list<array<string, mixed>>> */
    public function getProjectsByBundle(): array
    {
        $groups = [];
        foreach ($this->getProjects() as $project) {
            $groups[$project['bundle'] ?? ''][] = $project;
        }

        return $groups;
    }

    // A "role" may list several roles, all required: no role_hierarchy is shipped, so a parcours walking screens gated on different roles needs each of them held outright
    private function isGrantedRoles(array $project): bool
    {
        return array_all((array) ($project['role'] ?? []), fn (string $role): bool => $this->security->isGranted($role));
    }

    // Merged by hand so each project keeps its bundle, sorted by "order"
    private function declaredProjects(): array
    {
        // Admin urls built outside EasyAdmin (front, console) find no dashboard once its route map has left the cache, which only an admin request rebuilds (EasyAdmin issue #6680)
        if ([] === $this->adminRouteGenerator?->getDashboardRoutes()) {
            $this->adminRouteGenerator->generateAll();
        }

        $projects = [];
        foreach ($this->guidedProjectProviders as $provider) {
            $bundle = $this->bundleName($provider);
            foreach ($provider->getGuidedProjects() as $project) {
                $projects[] = [...$project, 'bundle' => $bundle];
            }
        }
        usort($projects, fn (array $a, array $b) => $a['order'] <=> $b['order']);

        return $projects;
    }

    // Read off the provider's namespace ("c975L\SiteBundle\..." gives "SiteBundle"), null for the application's own, which the page titles with the site's name
    private function bundleName(GuidedProjectProviderInterface $provider): ?string
    {
        return 1 === preg_match('/^c975L\\\\(\w+Bundle)\\\\/', $provider::class, $matches) ? $matches[1] : null;
    }

    // Project by slug, null if gone or lacking role, the role check guarding forged slugs
    public function getProject(string $slug): ?array
    {
        foreach ($this->getProjects() as $project) {
            if ($slug === $project['slug']) {
                return $project;
            }
        }

        return null;
    }

    // Whether the current user may follow a project, answered without building any of them - for a check run on every request, such as each Range request of a film (see SiteBundle's TutorialFilmController)
    public function isGranted(string $slug): bool
    {
        $project = array_find($this->declaredProjects(), fn (array $project): bool => $slug === $project['slug']);

        return null !== $project && $this->isGrantedRoles($project);
    }

    private function buildProject(array $project): array
    {
        $domain = $project['translation_domain'];

        return [
            'slug' => $project['slug'],
            'bundle' => $project['bundle'] ?? null,
            'label' => $this->translator->trans($project['label'], [], $domain),
            'description' => empty($project['description']) ? '' : $this->translator->trans($project['description'], [], $domain),
            'steps' => array_map(fn (array $step) => $this->buildStep($step, $domain), $project['steps']),
            'film' => $this->filmUrl($project['slug']),
        ];
    }

    // Film url from the site when it publishes one, else the ecosystem's, written without knowing which films exist
    private function filmUrl(string $slug): string
    {
        foreach ($this->tutorialFilmUrlProviders as $provider) {
            $url = $provider->getFilmUrl($slug);
            if (null !== $url) {
                return $url;
            }
        }

        return EcosystemUrls::TUTORIAL_FILM . '/' . rawurlencode($slug);
    }

    // "url" and "highlight" go through untranslated - the first is generated by the contributing bundle, the second is a CSS selector
    private function buildStep(array $step, string $domain): array
    {
        return [
            'label' => $this->translator->trans($step['label'], [], $domain),
            'description' => empty($step['description']) ? '' : $this->translator->trans($step['description'], [], $domain),
            // What the step sounds like spoken: read by the films of the back office, and by nothing on screen. A step without one falls back to its caption, which is better said badly than not said at all
            'narration' => empty($step['narration']) ? $this->spokenFallback($step, $domain) : $this->translator->trans($step['narration'], [], $domain . self::NARRATION_DOMAIN_SUFFIX),
            'url' => $step['url'] ?? null,
            'highlight' => $step['highlight'] ?? null,
        ];
    }

    // The caption and its explanation as one spoken passage, for a step nobody has written a sentence for yet
    private function spokenFallback(array $step, string $domain): string
    {
        $label = rtrim($this->translator->trans($step['label'], [], $domain), " \t.");
        $description = empty($step['description']) ? '' : $this->translator->trans($step['description'], [], $domain);

        return trim($label . '. ' . $description);
    }
}
