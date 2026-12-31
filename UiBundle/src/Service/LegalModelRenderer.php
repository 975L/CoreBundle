<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Service;

use c975L\ConfigBundle\Service\SiteLocales;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;

// Renders the bundle model then applies the sparse delta by "data-legal-id", skipping the DOM pass without one
class LegalModelRenderer
{
    public function __construct(
        private readonly Environment $twig,
        private readonly LegalModelPlaceholders $placeholders,
        private readonly LegalModelCatalog $catalog,
        private readonly TranslatorInterface $translator,
        private readonly SiteLocales $siteLocales,
    ) {
    }

    // Final HTML for a block: the model for this locale, the delta applied, the %config% markers resolved
    public function render(string $model, ?string $latestUpdate, array $customization, string $locale): string
    {
        $html = $this->placeholders->inLocale($locale, fn (): string => $this->renderModel($model, $latestUpdate, $locale));
        $html = $this->withTranslationNotice($html, $model, $locale);

        $customization = $this->forLocale($customization, $locale);
        if ('' !== $html && $this->isCustomized($customization)) {
            $html = $this->customize($html, $customization);
        }

        return $this->placeholders->substitute($html, $locale);
    }

    // Names the French version as the reference on a translated model; untagged, so neither a unit nor part of any hash
    private function withTranslationNotice(string $html, string $model, string $locale): string
    {
        $isTranslated = LegalModelCatalog::FALLBACK_LOCALE !== $locale && $this->hasTemplate($model, $locale);
        if (!$isTranslated || !\in_array(LegalModelCatalog::FALLBACK_LOCALE, $this->siteLocales->all(), true)) {
            return $html;
        }

        $notice = htmlspecialchars($this->translator->trans('text.legal_translation_notice', [], 'ui', $locale), \ENT_NOQUOTES);

        return (string) preg_replace_callback(
            '/<div class="legal\b[^>]*>/',
            static fn (array $match): string => $match[0] . '<p class="text text-center"><em>' . $notice . '</em></p>',
            $html,
            1,
        );
    }

    // Delta per locale: hiding and order apply to all languages, wording only to its own
    public function forLocale(array $customization, string $locale): array
    {
        $customization['overrides'] = self::overridesByLocale((array) ($customization['overrides'] ?? []))[$locale] ?? [];

        $extra = [];
        foreach ((array) ($customization['extra'] ?? []) as $section) {
            if (\is_array($section)) {
                $extra[] = [
                    ...$section,
                    'title' => self::textFor(self::textsOf($section['title'] ?? ''), $locale),
                    'content' => self::textFor(self::textsOf($section['content'] ?? ''), $locale),
                ];
            }
        }
        $customization['extra'] = $extra;

        return $customization;
    }

    // The overrides as [locale => [unit id => override]]. One stored before wording was split by language is the override itself, filed under the locale it was written in
    public static function overridesByLocale(array $overrides): array
    {
        $byLocale = [];
        foreach ($overrides as $key => $value) {
            if (!\is_array($value)) {
                continue;
            }

            if (array_any(['title', 'content', 'baseHash'], fn ($field) => \array_key_exists($field, $value))) {
                $byLocale[(string) ($value['baseLocale'] ?? LegalModelCatalog::FALLBACK_LOCALE)][(string) $key] = $value;
                continue;
            }

            foreach ($value as $id => $override) {
                if (\is_array($override)) {
                    $byLocale[(string) $key][(string) $id] = $override;
                }
            }
        }

        return $byLocale;
    }

    // An added section's title or content as [locale => text]. A plain string, stored before wording was split by language, is read as the fallback locale's
    public static function textsOf(mixed $text): array
    {
        if (\is_array($text)) {
            return array_filter(array_map(strval(...), $text), static fn (string $value): bool => '' !== trim($value));
        }

        return '' === trim((string) $text) ? [] : [LegalModelCatalog::FALLBACK_LOCALE => (string) $text];
    }

    // An added section's text in a locale: its own, else the fallback locale's, else whichever it was written in - a clause the client added is shown untranslated rather than dropped
    public static function textFor(array $texts, string $locale): string
    {
        return $texts[$locale] ?? $texts[LegalModelCatalog::FALLBACK_LOCALE] ?? (string) (reset($texts) ?: '');
    }

    // Shipped units in order, markers unresolved so renaming the site doesn't change hashes
    public function units(string $model, string $locale): array
    {
        // Markers, not values: the screen shows them to the client and the hashes must not move with the config
        $root = $this->parse($this->placeholders->withMarkers(fn (): string => $this->renderModel($model, null, $locale)));

        if (null === $root) {
            return [];
        }

        $units = [];
        foreach ($this->taggedChildren($root) as $element) {
            $isSection = 'SECTION' === $element->tagName;
            $units[] = $this->describe($element, $isSection ? 2 : 1);

            if (!$isSection) {
                continue;
            }

            foreach ($this->subUnits($element) as $subUnit) {
                $units[] = $this->describe($subUnit['heading'], 3, $subUnit['nodes']);
            }
        }

        return $units;
    }

    // Whitespace-insensitive hash of a unit body, stored with an override to detect later changes
    public static function hash(string $html): string
    {
        return hash('xxh128', trim((string) preg_replace('/\s+/u', ' ', $html)));
    }

    // Compares bodies without class and style, as Trix drops them and would mark every section rewritten
    public static function comparable(string $html): string
    {
        $html = (string) preg_replace('/\s+(class|style)="[^"]*"/i', '', $html);

        return trim((string) preg_replace('/\s+/u', ' ', $html));
    }

    // True as soon as the block carries any delta - the cheap guard keeping untouched blocks off the DOM path
    private function isCustomized(array $customization): bool
    {
        return array_any(['hidden', 'positions', 'overrides', 'extra'], fn ($key) => !empty($customization[$key]));
    }

    private function renderModel(string $model, ?string $latestUpdate, string $locale): string
    {
        if (!$this->catalog->has($model)) {
            return '';
        }

        return $this->twig->render($this->templatePath($model, $locale), ['latestUpdate' => $latestUpdate]);
    }

    // A locale with no template of its own falls back on the one the models are authored in, rather than throwing: a site adding a language shows its legal pages in French until someone translates them
    private function templatePath(string $model, string $locale): string
    {
        return sprintf('@c975LUi/models/%s.%s.html.twig', $model, $this->hasTemplate($model, $locale) ? $locale : LegalModelCatalog::FALLBACK_LOCALE);
    }

    // Tells whether the bundle ships this model in this very language
    private function hasTemplate(string $model, string $locale): bool
    {
        return $this->twig->getLoader()->exists(sprintf('@c975LUi/models/%s.%s.html.twig', $model, $locale));
    }

    private function parse(string $html): ?\Dom\Element
    {
        if ('' === trim($html)) {
            return null;
        }

        return \Dom\HTMLDocument::createFromString($html, \LIBXML_NOERROR)->querySelector('.legal');
    }

    private function customize(string $html, array $customization): string
    {
        $root = $this->parse($html);

        if (null === $root) {
            return $html;
        }

        $hidden = array_flip(array_filter((array) ($customization['hidden'] ?? []), is_string(...)));
        $overrides = (array) ($customization['overrides'] ?? []);
        $positions = (array) ($customization['positions'] ?? []);
        $extra = (array) ($customization['extra'] ?? []);

        $this->removeHidden($root, $hidden);
        $this->customizeUnits($root, $hidden, $overrides, $positions, $extra);

        $this->addExtra($root, '', $extra);
        $this->reorder($root, $this->asUnits($this->taggedChildren($root)), $positions);

        return $this->serialize($root);
    }

    // Hidden top-level units go first: no point customizing the inside of a section about to be removed
    private function removeHidden(\Dom\Element $root, array $hidden): void
    {
        foreach ($this->taggedChildren($root) as $element) {
            if (isset($hidden[$this->identifier($element)])) {
                $element->remove();
            }
        }
    }

    // Each unit still standing, rewritten with what the client typed in its place
    private function customizeUnits(\Dom\Element $root, array $hidden, array $overrides, array $positions, array $extra): void
    {
        foreach ($this->taggedChildren($root) as $element) {
            $id = $this->identifier($element);

            if ('SECTION' === $element->tagName) {
                $this->customizeSection($element, $id, $hidden, $overrides, $positions, $extra);
                continue;
            }

            // A tagged <div>/<p> ships with no heading of its own, so it gets the one the client typed
            $this->overrideNodes($this->bodyNodes($element), $overrides[$id] ?? null, $this->openHeading($element, $overrides[$id] ?? null));
        }
    }

    // Dom\Element::$outerHTML only exists since PHP 8.5, and the bundle runs on 8.4: the owning document serializes the node instead, which answers exactly the same HTML
    private function serialize(\Dom\Node $node): string
    {
        $document = $node->ownerDocument;

        return $document instanceof \Dom\HTMLDocument ? $document->saveHtml($node) : '';
    }

    // A section's own lead (what sits between its <h2> and its first <h3>) plus everything that happens inside it: hidden, rewritten, moved and added sub-sections
    private function customizeSection(\Dom\Element $section, string $id, array $hidden, array $overrides, array $positions, array $extra): void
    {
        $this->overrideNodes($this->sectionLead($section), $overrides[$id] ?? null, $section->querySelector('h2'));

        foreach ($this->subUnits($section) as $subUnit) {
            $subId = $this->identifier($subUnit['heading']);

            if (isset($hidden[$subId])) {
                foreach ([$subUnit['heading'], ...$subUnit['nodes']] as $node) {
                    $node->remove();
                }
                continue;
            }

            $this->overrideNodes($subUnit['nodes'], $overrides[$subId] ?? null, $subUnit['heading']);
        }

        $this->addExtra($section, $id, $extra);
        $this->reorder($section, $this->subUnitGroups($section), $positions);
    }

    // A title given to a headingless unit creates an <h2>, else the screen's edit would be lost
    private function openHeading(\Dom\Element $element, ?array $override): ?\Dom\Element
    {
        if ('' === trim((string) ($override['title'] ?? ''))) {
            return null;
        }

        $heading = $element->ownerDocument->createElement('h2');
        $element->insertBefore($heading, $element->firstChild);

        return $heading;
    }

    // Replaces a run of nodes by the client's own HTML, and the heading's wording when they retitled it. A null override, or one with neither a title nor content, leaves the bundle's text alone
    private function overrideNodes(array $nodes, ?array $override, ?\Dom\Element $heading): void
    {
        $title = trim((string) ($override['title'] ?? ''));
        if ('' !== $title && null !== $heading) {
            $heading->textContent = $title;
        }

        $content = trim((string) ($override['content'] ?? ''));
        if ('' === $content || [] === $nodes) {
            return;
        }

        $anchor = $nodes[0];
        $parent = $anchor->parentNode;
        if (null === $parent) {
            return;
        }

        foreach ($this->parseFragment($parent->ownerDocument, $content) as $node) {
            $parent->insertBefore($node, $anchor);
        }
        foreach ($nodes as $node) {
            $node->remove();
        }
    }

    // Everything a section holds between its heading and its first tagged sub-section
    private function sectionLead(\Dom\Element $section): array
    {
        $lead = [];
        foreach (iterator_to_array($section->childNodes) as $node) {
            if ($this->isSubHeading($node)) {
                break;
            }
            if ($node instanceof \Dom\Element && 'H2' === $node->tagName) {
                continue;
            }
            $lead[] = $node;
        }

        return $lead;
    }

    // An <h3> and the nodes it owns, up to the next one - the unit a client hides or rewrites at sub-level
    private function subUnits(\Dom\Element $section): array
    {
        $units = [];
        foreach (iterator_to_array($section->childNodes) as $node) {
            if ($this->isSubHeading($node)) {
                $units[] = ['heading' => $node, 'nodes' => []];
                continue;
            }
            if ([] !== $units) {
                $units[array_key_last($units)]['nodes'][] = $node;
            }
        }

        return $units;
    }

    // Walks runs as {id, nodes} for reorder(), keeping added sections separate from preceding sub-units
    private function subUnitGroups(\Dom\Element $section): array
    {
        $groups = [];
        foreach (iterator_to_array($section->childNodes) as $node) {
            if ($node instanceof \Dom\Element && $node->hasAttribute('data-legal-id')) {
                $groups[] = ['id' => $this->identifier($node), 'nodes' => [$node]];
                continue;
            }
            if ([] !== $groups) {
                $groups[array_key_last($groups)]['nodes'][] = $node;
            }
        }

        return $groups;
    }

    // Top-level elements in that same shape, one node each
    private function asUnits(array $elements): array
    {
        return array_map(
            fn (\Dom\Element $element): array => [
                'id' => $this->identifier($element),
                'nodes' => [$element],
            ],
            $elements
        );
    }

    // Dom\Element::getAttribute() answers null, not '', for an attribute that isn't there - and a null array key is both a deprecation and a silent match against every untagged node
    private function identifier(\Dom\Element $element): string
    {
        return (string) $element->getAttribute('data-legal-id');
    }

    private function isSubHeading(mixed $node): bool
    {
        return $node instanceof \Dom\Element
            && 'H3' === $node->tagName
            && $node->hasAttribute('data-legal-id');
    }

    // The client's own sections, appended to the scope they belong to - reorder() then slots them in at the position they were given
    private function addExtra(\Dom\Element $container, string $parentId, array $extra): void
    {
        foreach ($extra as $index => $section) {
            if (!\is_array($section) || $parentId !== (string) ($section['parent'] ?? '')) {
                continue;
            }

            $title = trim((string) ($section['title'] ?? ''));
            $content = trim((string) ($section['content'] ?? ''));
            if ('' === $title && '' === $content) {
                continue;
            }

            $container->append($container->ownerDocument->createTextNode("\n\t"));
            $container->append($this->buildExtra(
                $container->ownerDocument,
                (string) ($section['id'] ?? ('extra-' . $index)),
                $title,
                $content,
                '' !== $parentId,
            ));
        }
    }

    // Added sub-sections wrap <h3> and content, top ones are <section>, or <div> without a heading
    private function buildExtra(\Dom\Document $doc, string $id, string $title, string $content, bool $isSubLevel): \Dom\Element
    {
        $wrapper = $doc->createElement($isSubLevel || '' === $title ? 'div' : 'section');
        $wrapper->setAttribute('data-legal-id', $id);

        if ('' !== $title) {
            $heading = $doc->createElement($isSubLevel ? 'h3' : 'h2');
            $heading->textContent = $title;
            $wrapper->append($heading);
        }

        foreach ($this->parseFragment($doc, $content) as $node) {
            $wrapper->append($node);
        }

        return $wrapper;
    }

    // Re-appends a scope's units in client order, untagged content staying put, nothing done without positions
    private function reorder(\Dom\Element $container, array $units, array $positions): void
    {
        if ([] === $units || [] === array_intersect_key($positions, array_flip(array_column($units, 'id')))) {
            return;
        }

        $ranked = [];
        foreach ($units as $rank => $unit) {
            $ranked[] = [
                // Natural index on the stored per-scope scale, a *10 scale having sent new bundle sections to the end
                'position' => isset($positions[$unit['id']]) ? (float) $positions[$unit['id']] : (float) $rank,
                'rank' => $rank,
                'nodes' => $unit['nodes'],
            ];
        }

        usort($ranked, static fn (array $a, array $b): int => [$a['position'], $a['rank']] <=> [$b['position'], $b['rank']]);

        foreach ($ranked as $unit) {
            $container->append($container->ownerDocument->createTextNode("\n\t"));
            foreach ($unit['nodes'] as $node) {
                $container->append($node);
            }
        }
    }

    // Element children carrying an identifier, as a plain array: the caller detaches and moves them, which a live HTMLCollection would not survive
    private function taggedChildren(\Dom\Element $root): array
    {
        $tagged = [];
        foreach (iterator_to_array($root->childNodes) as $node) {
            if ($node instanceof \Dom\Element && $node->hasAttribute('data-legal-id')) {
                $tagged[] = $node;
            }
        }

        return $tagged;
    }

    // An element's content, heading excluded
    private function bodyNodes(\Dom\Element $element): array
    {
        return array_values(array_filter(
            iterator_to_array($element->childNodes),
            static fn (mixed $node): bool => !($node instanceof \Dom\Element && \in_array($node->tagName, ['H2', 'H3'], true)),
        ));
    }

    private function parseFragment(\Dom\Document $doc, string $html): array
    {
        $wrapper = $doc->createElement('div');
        $wrapper->innerHTML = $html;

        return iterator_to_array($wrapper->childNodes);
    }

    // One unit as the customization screen and the drift check see it
    private function describe(\Dom\Element $element, int $level, ?array $bodyNodes = null): array
    {
        $heading = match ($level) {
            2 => $element->querySelector('h2'),
            3 => $element,
            default => null,
        };
        $body = match ($level) {
            2 => $this->sectionLead($element),
            3 => $bodyNodes ?? [],
            default => $this->bodyNodes($element),
        };

        $html = '';
        foreach ($body as $node) {
            $html .= $node instanceof \Dom\Element ? $this->serialize($node) : $node->textContent;
        }

        return [
            'id' => $this->identifier($element),
            'level' => $level,
            'title' => null !== $heading ? trim($heading->textContent) : '',
            'html' => trim($html),
            'hash' => self::hash($html),
        ];
    }
}
