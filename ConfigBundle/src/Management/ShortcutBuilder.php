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

// Merges shortcuts into categories rendered as titled rows of tiles
class ShortcutBuilder
{
    // Fallback category for a shortcut not opting into one (see ShortcutProviderInterface::getShortcuts())
    private const string OTHER_CATEGORY_LABEL = 'label.shortcuts_category_other';
    private const string OTHER_CATEGORY_TRANSLATION_DOMAIN = 'config';

    public function __construct(
        private readonly iterable $shortcutProviders,
        private readonly TranslatorInterface $translator,
    ) {
    }

    // Returns categories ordered by translated label, each with its shortcuts ordered the same way
    /** @return list<array{label: string, shortcuts: list<array<string, mixed>>}> */
    public function getCategories(): array
    {
        $shortcuts = ProviderMerger::merge($this->shortcutProviders, fn (ShortcutProviderInterface $provider) => $provider->getShortcuts());

        $categories = [];
        foreach ($shortcuts as $shortcut) {
            // 'warning' defaults to 'active', since an "on" state is not always what needs attention
            $shortcut['warning'] ??= $shortcut['active'] ?? false;

            $category = $shortcut['category'] ?? ['label' => self::OTHER_CATEGORY_LABEL, 'translation_domain' => self::OTHER_CATEGORY_TRANSLATION_DOMAIN];
            $key = $category['translation_domain'] . '.' . $category['label'];
            $categories[$key] ??= ['label' => $this->translator->trans($category['label'], [], $category['translation_domain']), 'shortcuts' => []];
            $categories[$key]['shortcuts'][] = $shortcut;
        }

        uasort($categories, fn (array $a, array $b) => strcasecmp($a['label'], $b['label']));

        return array_values(array_map(static function (array $category): array {
            uasort($category['shortcuts'], fn (array $a, array $b) => strcasecmp($a['label'], $b['label']));
            $category['shortcuts'] = array_values($category['shortcuts']);

            return $category;
        }, $categories));
    }
}
