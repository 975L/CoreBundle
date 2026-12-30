<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Management;

use Symfony\Contracts\Translation\TranslatorInterface;

// Tour steps from MenuBuilder menus and links plus header buttons, matched by href, skipping those the role hides
class OnboardingStepBuilder
{
    public function __construct(
        private readonly MenuBuilder $menuBuilder,
        private readonly MenuEntryResolver $menuEntryResolver,
        private readonly TranslatorInterface $translator,
    ) {
    }

    // Steps in sidebar order, essential then advanced, links leaving the admin last
    public function getSteps(): array
    {
        $steps = [];

        foreach ($this->menuBuilder->getOrderedMenus() as $entry) {
            if (!$this->menuEntryResolver->isGranted($entry)) {
                continue;
            }

            // A step is highlighted by matching its url against the sidebar's own href, so both kinds are spelled the way the sidebar spells them
            $steps[] = $this->buildStep($this->menuEntryResolver->url($entry), $entry);
        }

        // What is left is every link leaving the admin, the ones getOrderedMenus() skips because the sidebar gathers them in its own section, below every menu
        foreach ($this->menuBuilder->getLinks() as $link) {
            if (!MenuBuilder::leavesTheAdmin($link) || !$this->menuEntryResolver->isGranted($link)) {
                continue;
            }

            $steps[] = $this->buildStep($this->menuEntryResolver->url($link), $link);
        }

        return $steps;
    }

    // Steps for dashboard header buttons, guided projects then ecosystem links, matched by a[href]
    public function getHeaderSteps(bool $hasGuidedProjects = false): array
    {
        return [
            ...($hasGuidedProjects ? [$this->buildStep($this->menuEntryResolver->url(['name' => 'management_guided_projects_index']), ['label' => 'label.guided_projects', 'description' => 'label.guided_projects_help', 'narration' => 'narration.guided_projects', 'translation_domain' => 'config'])] : []),
            $this->buildStep(EcosystemUrls::TUTORIALS, ['label' => 'label.tutorials', 'description' => 'label.tutorials_help', 'narration' => 'narration.tutorials', 'translation_domain' => 'config']),
            $this->buildStep(EcosystemUrls::BLOCK_SHOWCASE, ['label' => 'label.block_showcase', 'description' => 'label.block_showcase_help', 'narration' => 'narration.block_showcase', 'translation_domain' => 'config']),
        ];
    }

    // Unused features panel step, pointed by selector since its hrefs would match the sidebar first
    public function getUnusedFeaturesSteps(array $features): array
    {
        if ([] === $features) {
            return [];
        }

        return [[
            ...$this->buildStep('', ['label' => 'label.unused_features', 'description' => 'label.unused_features_intro', 'narration' => 'narration.unused_features', 'translation_domain' => 'config']),
            'highlight' => '[data-unused-features]',
        ]];
    }

    // Same label/description resolution as MenuBuilder::getMenuItems() for a link (see its 'label_parameters' handling) - kept in sync by hand since both operate on the same MenuProviderInterface item shape
    private function buildStep(string $url, array $item): array
    {
        $label = $this->translator->trans($item['label'], $item['label_parameters'] ?? [], $item['translation_domain']);
        $description = empty($item['description']) ? '' : $this->translator->trans($item['description'], [], $item['translation_domain']);

        return [
            'url' => $url,
            'label' => $label,
            'description' => $description,
            // What the step sounds like spoken, read by the films of the back office and drawn nowhere. An entry nobody has written a sentence for falls back to its caption, better said badly than not said at all
            'narration' => empty($item['narration'])
                ? trim(rtrim($label, " \t.") . '. ' . $description)
                : $this->translator->trans($item['narration'], [], $item['translation_domain'] . GuidedProjectBuilder::NARRATION_DOMAIN_SUFFIX),
        ];
    }
}
