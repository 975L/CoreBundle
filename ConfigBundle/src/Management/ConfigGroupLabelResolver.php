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

// What a config group is called on screen, and the order those names come in - the group itself being stored as an English slug, which is neither what the admin reads nor what they look the row up by
class ConfigGroupLabelResolver
{
    // Three drawer bands, unlisted bundle drawers falling in the middle one
    public const string BAND_SITE = 'site';

    public const string BAND_FEATURES = 'features';

    public const string BAND_TECHNICAL = 'technical';

    private const array BANDS = [
        self::BAND_SITE => ['general', 'legal', 'credits', 'email', 'theme', 'seo', 'site'],
        self::BAND_TECHNICAL => ['system', 'security', 'backup', 'messenger', 'health_check'],
    ];

    public function __construct(
        private readonly TranslatorInterface $translator,
    ) {
    }

    public function label(?string $group): string
    {
        return $group ? $this->translator->trans('label.group_' . $group, [], 'config') : '';
    }

    // Sorts drawers by label, with Collator when intl is available so accents sort properly
    /**
     * @param array<string, int> $counts count per group, keyed by slug
     *
     * @return array<string, int>
     */
    public function sortByLabel(array $counts): array
    {
        $labels = [];
        foreach (array_keys($counts) as $group) {
            $labels[$group] = $this->label($group);
        }

        $collator = class_exists(\Collator::class) ? new \Collator(\Locale::getDefault()) : null;
        uksort($counts, fn (string $a, string $b): int => null !== $collator
            ? (int) $collator->compare($labels[$a], $labels[$b])
            : strnatcasecmp($labels[$a], $labels[$b]));

        return $counts;
    }

    // Cuts drawers into the three bands the screen reads in, leaving empty bands out
    /**
     * @param array<string, int> $counts count per group, keyed by slug
     *
     * @return array<string, array<string, int>> band => group => count
     */
    public function bands(array $counts): array
    {
        $bands = [];
        foreach ([self::BAND_SITE, self::BAND_FEATURES, self::BAND_TECHNICAL] as $band) {
            $rows = array_filter($counts, fn (string $group): bool => $band === $this->band($group), \ARRAY_FILTER_USE_KEY);
            if ([] !== $rows) {
                $bands[$band] = $this->sortByLabel($rows);
            }
        }

        return $bands;
    }

    private function band(string $group): string
    {
        foreach (self::BANDS as $band => $groups) {
            if (\in_array($group, $groups, true)) {
                return $band;
            }
        }

        return self::BAND_FEATURES;
    }
}
