<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Service;

// Translates between what the customization screen shows and the sparse delta stored in the block's data, and answers the one question the drift check asks: has the bundle rewritten a passage this client had already replaced?
//
// The screen shows the bundle's own wording, editable in place, rather than empty "override me" fields. What comes back is therefore compared against that wording (see LegalModelRenderer::comparable()) and only a real difference is stored - a client who opens the screen and saves it untouched stores nothing at all and keeps receiving the bundle's updates.
class LegalModelCustomizer
{
    // Units of a model per locale, resolved once - the screen needs them, and so does every override it stamps
    private array $units = [];

    public function __construct(
        private readonly LegalModelRenderer $renderer,
    ) {
    }

    public function units(string $model, string $locale): array
    {
        return $this->units[$model . '.' . $locale] ??= $this->renderer->units($model, $locale);
    }

    // One form row per unit the bundle ships, pre-filled with the text as it currently stands in this locale: the client's own version where they wrote one, ours everywhere else
    public function toFormData(array $units, array $customization, string $locale): array
    {
        $customization = $this->renderer->forLocale($customization, $locale);
        $hidden = array_flip((array) ($customization['hidden'] ?? []));
        $positions = (array) ($customization['positions'] ?? []);
        $overrides = (array) ($customization['overrides'] ?? []);

        $rows = [];
        foreach ($this->ordered($units, $positions) as $rank => $unit) {
            $rows[] = $this->formRow($unit, $rank, isset($hidden[$unit['id']]), $overrides[$unit['id']] ?? []);
        }

        return [
            'units' => $rows,
            'extra' => array_values(array_map($this->extraRow(...), (array) ($customization['extra'] ?? []))),
        ];
    }

    // One unit as the screen shows it: the client's own wording where they wrote one, the bundle's otherwise
    private function formRow(array $unit, int $rank, bool $hidden, array $override): array
    {
        return [
            'id' => $unit['id'],
            'hidden' => $hidden,
            'position' => $rank,
            'title' => (string) ($override['title'] ?? $unit['title']),
            'content' => (string) ($override['content'] ?? $unit['html']),
        ];
    }

    // One added section as the screen shows it, every key read back as text
    private function extraRow(array $section): array
    {
        return [
            'id' => (string) ($section['id'] ?? ''),
            'parent' => (string) ($section['parent'] ?? ''),
            'title' => (string) ($section['title'] ?? ''),
            'content' => (string) ($section['content'] ?? ''),
        ];
    }

    // The submitted screen boiled back down to a delta: only what actually differs from the bundle is kept. The screen shows one locale's wording, so the other locales' are carried over from the current delta untouched
    public function toCustomization(array $formData, array $units, string $locale, array $current = []): array
    {
        $byId = array_combine(array_column($units, 'id'), $units);

        [$hidden, $localOverrides, $submitted] = $this->submittedUnits($formData, $byId, $locale);

        $overrides = LegalModelRenderer::overridesByLocale((array) ($current['overrides'] ?? []));
        $overrides[$locale] = $localOverrides;
        $extra = $this->submittedExtra($formData, (array) ($current['extra'] ?? []), $locale);

        return array_filter([
            'hidden' => $hidden,
            'positions' => [...$this->reorderedScopes($units, $submitted), ...$this->extraPositions($current, $extra)],
            'overrides' => array_filter($overrides),
            'extra' => $extra,
        ]);
    }

    // The positions an added section was given (see LegalModelTools::customize()), kept while it stands: the screen ranks the bundle's units only, and saving it must not send a section placed first back to the end
    private function extraPositions(array $current, array $extra): array
    {
        return array_intersect_key((array) ($current['positions'] ?? []), array_flip(array_column($extra, 'id')));
    }

    // The model's own units as the screen sends them back: what was hidden, what was rewritten, and where each was ranked
    // @return array{0: list<string>, 1: array<string, array>, 2: array<string, int>}
    private function submittedUnits(array $formData, array $byId, string $locale): array
    {
        $hidden = [];
        $overrides = [];
        $submitted = [];

        foreach ((array) ($formData['units'] ?? []) as $row) {
            $id = (string) ($row['id'] ?? '');
            // A row whose unit vanished from the model between display and submit is dropped rather than stored against an identifier nothing renders any more
            if ('' === $id || !isset($byId[$id])) {
                continue;
            }

            $submitted[$id] = (int) ($row['position'] ?? 0);

            if ($row['hidden'] ?? false) {
                $hidden[] = $id;
            }

            $override = $this->overrideOf($row, $byId[$id], $locale);
            if (null !== $override) {
                $overrides[$id] = $override;
            }
        }

        return [$hidden, $overrides, $submitted];
    }

    // What one row keeps of the bundle's own wording, or null when it says exactly what the bundle already said
    private function overrideOf(array $row, array $unit, string $locale): ?array
    {
        $title = trim((string) ($row['title'] ?? ''));
        $content = trim((string) ($row['content'] ?? ''));

        if ($this->matchesBundle($title, $content, $unit)) {
            return null;
        }

        return [
            'title' => $title,
            'content' => $content,
            // Fingerprint of the bundle text this override replaces, and the locale it was taken from - the drift check compares against exactly that, see LegalModelRenderer::hash()
            'baseHash' => (string) $unit['hash'],
            'baseLocale' => $locale,
        ];
    }

    // The sections the client added of their own, their wording kept per locale. A row left without text in any locale adds nothing
    private function submittedExtra(array $formData, array $current, string $locale): array
    {
        $previous = array_column(array_filter($current, \is_array(...)), null, 'id');

        $extra = [];
        foreach ((array) ($formData['extra'] ?? []) as $section) {
            $id = $this->extraId($section);
            [$titles, $contents] = $this->localizedTexts((array) ($previous[$id] ?? []), $section, $locale);

            if ([] === $titles && [] === $contents) {
                continue;
            }

            $extra[] = [
                'id' => $id,
                'parent' => (string) ($section['parent'] ?? ''),
                'title' => $titles,
                'content' => $contents,
            ];
        }

        return $extra;
    }

    // One added section's titles and contents per locale once this locale's row is taken in. A locale with no text of its own is shown another's: saved as it was shown, that is no translation, and nothing is stored for it
    /** @return array{0: array<string, string>, 1: array<string, string>} */
    private function localizedTexts(array $previous, array $row, string $locale): array
    {
        $titles = LegalModelRenderer::textsOf($previous['title'] ?? '');
        $contents = LegalModelRenderer::textsOf($previous['content'] ?? '');
        $title = trim((string) ($row['title'] ?? ''));
        $content = trim((string) ($row['content'] ?? ''));

        $untranslated = !isset($titles[$locale]) && !isset($contents[$locale])
            && $title === trim(LegalModelRenderer::textFor($titles, $locale))
            && LegalModelRenderer::comparable($content) === LegalModelRenderer::comparable(LegalModelRenderer::textFor($contents, $locale));
        if ($untranslated) {
            return [$titles, $contents];
        }

        return [
            LegalModelRenderer::textsOf([...$titles, $locale => $title]),
            LegalModelRenderer::textsOf([...$contents, $locale => $content]),
        ];
    }

    // The identifier an added section keeps across saves, minted on the first one - the screen posts none for a row that has just been typed
    private function extraId(array $section): string
    {
        $id = (string) ($section['id'] ?? '');

        return '' !== $id ? $id : uniqid('extra-');
    }

    // The block's data with a freshly computed delta merged in. An empty delta drops the key entirely rather than storing "customization": [] - saving the screen without changing anything has to leave the block byte-for-byte as it was, or "untouched" would not be a no-op
    public function apply(array $data, array $customization): array
    {
        if ([] === $customization) {
            unset($data['customization']);

            return $data;
        }

        return [...$data, 'customization' => $customization];
    }

    // Overrides whose bundle text has changed since they were written, as [id => the model's current unit], in one locale or, without one, in all of them. Nothing is applied automatically: only the client can decide whether a reworded clause of ours belongs in a text they took responsibility for
    public function drifted(string $model, array $customization, ?string $locale = null): array
    {
        $drifted = [];

        foreach (LegalModelRenderer::overridesByLocale((array) ($customization['overrides'] ?? [])) as $overridesLocale => $overrides) {
            if (null !== $locale && $locale !== $overridesLocale) {
                continue;
            }

            $units = $this->units($model, (string) $overridesLocale);
            $byId = array_combine(array_column($units, 'id'), $units);
            foreach ($overrides as $id => $override) {
                $current = $byId[$id] ?? null;

                // A unit that disappeared from the model is not drift - the override simply has nothing left to apply to, and the renderer ignores it
                if (null === $current || ($override['baseHash'] ?? '') === $current['hash']) {
                    continue;
                }

                $drifted[$id] = $current;
            }
        }

        return $drifted;
    }

    // How many units carry an override, every locale counted
    public function overriddenCount(array $customization): int
    {
        return array_sum(array_map(\count(...), LegalModelRenderer::overridesByLocale((array) ($customization['overrides'] ?? []))));
    }

    // True when what came back is, to the character that matters, still the bundle's own text
    private function matchesBundle(string $title, string $content, array $unit): bool
    {
        return $title === trim((string) $unit['title'])
            && LegalModelRenderer::comparable($content) === LegalModelRenderer::comparable((string) $unit['html']);
    }

    // The units as the screen lists them, and as toFormData() indexes its rows: document order, unless the client already dragged some around. The screen nests them back into a tree from this same list, so both must walk it identically
    public function ordered(array $units, array $positions): array
    {
        if ([] === $positions) {
            return $units;
        }

        $ranked = [];
        $scopeRanks = [];
        foreach ($units as $rank => $unit) {
            $scope = $this->scopeOf($unit['id']);

            // Its natural index within its own scope, not in the flat list: stored positions are dense 0-based per-scope indices (see reorderedScopes()), so a unit nobody ever dragged only slots back in where the bundle put it when it is measured on that same scale. LegalModelRenderer::reorder() sorts on the identical one, which is what keeps the screen and the published page showing the same order
            $scopeRank = $scopeRanks[$scope] = ($scopeRanks[$scope] ?? -1) + 1;

            $ranked[] = [
                'scope' => $scope,
                'position' => $positions[$unit['id']] ?? $scopeRank,
                'rank' => $rank,
                'unit' => $unit,
            ];
        }

        // Sorted within a scope only: a sub-section never climbs out of the section it documents
        usort($ranked, static fn (array $a, array $b): int => [$a['scope'], $a['position'], $a['rank']] <=> [$b['scope'], $b['position'], $b['rank']]);

        return $this->interleave(array_column($ranked, 'unit'));
    }

    // Sub-units follow the section they belong to, whatever the sort above did to the flat list
    private function interleave(array $units): array
    {
        $ordered = [];
        foreach ($units as $unit) {
            if ('' !== $this->scopeOf($unit['id'])) {
                continue;
            }

            $ordered[] = $unit;
            foreach ($units as $candidate) {
                if ($unit['id'] === $this->scopeOf($candidate['id'])) {
                    $ordered[] = $candidate;
                }
            }
        }

        return $ordered;
    }

    // Positions are stored per scope, and only for a scope the client actually reordered - dragging nothing must leave the delta empty. When one did move, every unit of that scope is pinned, so the stored order is total rather than half-natural
    private function reorderedScopes(array $units, array $submitted): array
    {
        $scopes = [];
        foreach ($units as $rank => $unit) {
            if (isset($submitted[$unit['id']])) {
                $scopes[$this->scopeOf($unit['id'])][] = ['id' => $unit['id'], 'rank' => $rank, 'position' => $submitted[$unit['id']]];
            }
        }

        $positions = [];
        foreach ($scopes as $rows) {
            $byPosition = $rows;
            usort($byPosition, static fn (array $a, array $b): int => [$a['position'], $a['rank']] <=> [$b['position'], $b['rank']]);

            if (array_column($byPosition, 'id') === array_column($rows, 'id')) {
                continue;
            }

            foreach ($byPosition as $index => $row) {
                $positions[$row['id']] = $index;
            }
        }

        return $positions;
    }

    // A sub-section's identifier is dotted under its section's ("regulations.dpo"); everything else is top level
    public function scopeOf(string $id): string
    {
        $dot = strpos($id, '.');

        return false === $dot ? '' : substr($id, 0, $dot);
    }
}
