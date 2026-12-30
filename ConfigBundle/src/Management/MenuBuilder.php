<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Management;

use c975L\ConfigBundle\Service\ConfigServiceInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Menu\MenuItemInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Contracts\Translation\TranslatorInterface;

// Merges the menus/links contributed by every MenuProvider so bundles sharing the same section appear as one group, with items sorted alphabetically
class MenuBuilder
{
    // Fixed label for the single, merged "links" section, regardless of which bundle contributes links
    private const string LINKS_SECTION_LABEL = 'label.links';
    private const string LINKS_SECTION_TRANSLATION_DOMAIN = 'config';

    // Fixed label and icon for the single, merged "Avancé" submenu, regardless of which bundle contributes an advanced-tier section
    private const string ADVANCED_SUBMENU_LABEL = 'label.menu_advanced';
    private const string ADVANCED_SUBMENU_TRANSLATION_DOMAIN = 'config';
    private const string ADVANCED_SUBMENU_ICON = 'fas fa-screwdriver-wrench';

    // Key (translation_domain.label) of the section every c975L bundle contributing back-office screens shares, kept first whatever the order its bundles were registered in
    private const string PINNED_SECTION_KEY = 'site.label.management';

    public function __construct(
        private readonly iterable $menuProviders,
        private readonly ConfigServiceInterface $configService,
        private readonly TranslatorInterface $translator,
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {
    }

    // Sets the action explicitly so plain #[AdminRoute] screens resolve and match tour highlights by href
    private function buildMenuItem(array $menu): MenuItemInterface
    {
        return MenuItem::linkTo($menu['controller'], new TranslatableMessage($menu['label'], [], $menu['translation_domain']), $menu['icon'])
            ->setAction($menu['action'] ?? Action::INDEX)
            // Optional per-menu role, defaulting to the admin bar since CRUD permissions cannot be read
            ->setPermission($menu['role'] ?? $this->configService->get('site-role-admin'));
    }

    // Collapsible sections except "management", 'advanced' items collected into one submenu last, tier resolved per item
    public function getMenuItems(): iterable
    {
        $advancedItems = [];

        foreach ($this->getGroupedMenus() as $key => $section) {
            [$essentialItems, $sectionAdvancedItems] = $this->sectionItems($section);
            $advancedItems = array_merge($advancedItems, $sectionAdvancedItems);

            // Nothing to draw: either the section contributes no items at all, or every one of them moved to "Avancé" - an empty submenu is rendered as nothing by EasyAdmin anyway (see its menu.html.twig)
            if ([] === $essentialItems) {
                continue;
            }

            $submenu = MenuItem::subMenu(new TranslatableMessage($section['label'], [], $section['translation_domain']), $section['icon'] ?? null)
                ->setSubItems($essentialItems);

            // The shared "management" section stays expanded and not collapsible, the accordion never closing it
            if (self::PINNED_SECTION_KEY === $key) {
                $submenu->keepOpen();
            }

            yield $submenu;
        }

        // Gathers links leaving the admin into one section, resolved first so 'advanced' ones join the submenu
        $essentialLinks = [];
        foreach ($this->getLinks() as $link) {
            if (!self::leavesTheAdmin($link)) {
                continue;
            }

            $item = $this->buildLinkItem($link);

            if ('advanced' === ($link['tier'] ?? 'essential')) {
                $advancedItems[] = $item;
            } else {
                $essentialLinks[] = $item;
            }
        }

        if ([] !== $advancedItems) {
            yield MenuItem::subMenu(new TranslatableMessage(self::ADVANCED_SUBMENU_LABEL, [], self::ADVANCED_SUBMENU_TRANSLATION_DOMAIN), self::ADVANCED_SUBMENU_ICON)->setSubItems($advancedItems);
        }

        yield from $this->getLinkItems($essentialLinks);
    }

    // Splits a section into kept and advanced entries, back office route links sorted with their bundle's
    /**
     * @return array{0: MenuItemInterface[], 1: MenuItemInterface[]}
     */
    private function sectionItems(array $section): array
    {
        $essentialItems = [];
        $advancedItems = [];

        foreach ($this->sortAlphabetically(array_merge(array_values($section['items']), array_values(self::internalLinks($section['links'])))) as $entry) {
            $item = isset($entry['controller']) ? $this->buildMenuItem($entry) : $this->buildLinkItem($entry);

            // A link's tier is its own, section defaults applying only to menus
            if ('advanced' === self::entryTier($entry, $section)) {
                $advancedItems[] = $item;
            } else {
                $essentialItems[] = $item;
            }
        }

        return [$essentialItems, $advancedItems];
    }

    // An item's own tier wins over its section's default
    private static function tier(array $menu, array $section): string
    {
        return $menu['tier'] ?? $section['tier'] ?? 'essential';
    }

    // The tier of a section entry, whether menu or internal link - a menu inherits its section's default (see getMenuSection()), a link never does, so that it is grouped the same way wherever it is drawn
    private static function entryTier(array $entry, array $section): string
    {
        return isset($entry['controller']) ? self::tier($entry, $section) : ($entry['tier'] ?? 'essential');
    }

    // Links with a target leave the dashboard into "Liens", public so OnboardingStepBuilder shares the rule
    public static function leavesTheAdmin(array $link): bool
    {
        return isset($link['target']);
    }

    // The links of a section that stay inside the admin, the others being gathered in the "Liens" section
    private static function internalLinks(array $links): array
    {
        return array_filter($links, static fn (array $link) => !self::leavesTheAdmin($link));
    }

    // The "Liens" section, rendered last and only when at least one link stayed out of the "Avancé" submenu
    private function getLinkItems(array $links): iterable
    {
        if ([] === $links) {
            return;
        }

        yield MenuItem::section(new TranslatableMessage(self::LINKS_SECTION_LABEL, [], self::LINKS_SECTION_TRANSLATION_DOMAIN));

        yield from $links;
    }

    private function buildLinkItem(array $link): MenuItemInterface
    {
        $item = MenuItem::linkToUrl(
            new TranslatableMessage($link['label'], $link['label_parameters'] ?? [], $link['translation_domain']),
            $link['icon'],
            $this->linkUrl($link)
        );

        // Optional per-link role, links ranging from public to editor-only pages so no default fits
        if (isset($link['role'])) {
            $item->setPermission($link['role']);
        }

        // Optional link target, "_blank" getting an external-link glyph from management.scss
        if (isset($link['target'])) {
            $item->setLinkTarget($link['target']);
        }

        return $item;
    }

    // Literal "url" wins, else route via plain router not linkToRoute() which wraps it, absolute when leaving the admin
    private function linkUrl(array $link): string
    {
        if (isset($link['url'])) {
            return $link['url'];
        }

        $referenceType = isset($link['target'])
            ? UrlGeneratorInterface::ABSOLUTE_URL
            : UrlGeneratorInterface::ABSOLUTE_PATH;

        return $this->urlGenerator->generate($link['name'], [], $referenceType);
    }

    // Returns all menus, merged across providers and sorted alphabetically
    public function getMenus(): array
    {
        return $this->sortAlphabetically(ProviderMerger::merge($this->menuProviders, fn (MenuProviderInterface $provider) => $provider->getMenus()));
    }

    // Returns all links, merged across providers and sorted alphabetically
    public function getLinks(): array
    {
        return $this->sortAlphabetically(ProviderMerger::merge($this->menuProviders, fn (MenuProviderInterface $provider) => $provider->getLinks()));
    }

    // Internal entries flattened in sidebar order, essential then advanced, so tour steps follow what users see
    public function getOrderedMenus(): array
    {
        $essential = [];
        $advanced = [];

        foreach ($this->getGroupedMenus() as $section) {
            // Merged and sorted exactly as getMenuItems() does it, an internal link sitting among the entries of the bundle contributing it
            foreach ($this->sortAlphabetically(array_merge($section['items'], self::internalLinks($section['links']))) as $key => $entry) {
                if ('advanced' === self::entryTier($entry, $section)) {
                    $advanced[$key] = $entry;
                } else {
                    $essential[$key] = $entry;
                }
            }
        }

        return $essential + $advanced;
    }

    // Groups menus and internal links by section, merging providers that share one
    private function getGroupedMenus(): array
    {
        $sections = [];
        foreach ($this->menuProviders as $provider) {
            $section = $provider->getMenuSection();
            $key = $section['translation_domain'] . '.' . $section['label'];
            $sections[$key] ??= $section + ['items' => [], 'links' => []];
            $sections[$key]['items'] = array_merge($sections[$key]['items'], $provider->getMenus());
            $sections[$key]['links'] = array_merge($sections[$key]['links'], $provider->getLinks());
        }

        foreach ($sections as &$section) {
            $section['items'] = $this->sortAlphabetically($section['items']);
        }
        unset($section);

        return $this->sortSections($sections);
    }

    // Sections with "management" first then by label, so later bundles do not land at the bottom
    private function sortSections(array $sections): array
    {
        uksort($sections, function (string $a, string $b) use ($sections) {
            if (self::PINNED_SECTION_KEY === $a || self::PINNED_SECTION_KEY === $b) {
                return self::PINNED_SECTION_KEY === $a ? -1 : 1;
            }

            return strcasecmp(
                $this->translator->trans($sections[$a]['label'], [], $sections[$a]['translation_domain']),
                $this->translator->trans($sections[$b]['label'], [], $sections[$b]['translation_domain']),
            );
        });

        return $sections;
    }

    // Sorts by label keeping keys, 'pinned' links last and 'first' menus opening their section
    private function sortAlphabetically(array $items): array
    {
        uasort($items, function (array $a, array $b) {
            $firstA = $a['first'] ?? false;
            $firstB = $b['first'] ?? false;
            if ($firstA !== $firstB) {
                return $firstB <=> $firstA;
            }

            $pinnedA = $a['pinned'] ?? false;
            $pinnedB = $b['pinned'] ?? false;
            if ($pinnedA !== $pinnedB) {
                return $pinnedA <=> $pinnedB;
            }

            return strcasecmp(
                $this->translator->trans($a['label'], [], $a['translation_domain']),
                $this->translator->trans($b['label'], [], $b['translation_domain']),
            );
        });

        return $items;
    }
}
