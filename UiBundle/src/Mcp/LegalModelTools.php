<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Mcp;

use c975L\ConfigBundle\Mcp\McpGuard;
use c975L\ConfigBundle\Mcp\McpTool;
use c975L\ConfigBundle\Service\SiteLocales;
use c975L\UiBundle\Entity\Block;
use c975L\UiBundle\Form\StripInlineStyleTransformer;
use c975L\UiBundle\Registry\BlockLocationRegistry;
use c975L\UiBundle\Repository\BlockRepository;
use c975L\UiBundle\Service\BlockCacheInvalidator;
use c975L\UiBundle\Service\LegalModelCatalog;
use c975L\UiBundle\Service\LegalModelCustomizer;
use c975L\UiBundle\Service\LegalModelPlaceholders;
use c975L\UiBundle\Service\LegalModelRenderer;
use Doctrine\ORM\EntityManagerInterface;
use Mcp\Server\Exception\ToolCallException;

// The legal documents of the site (legal_model blocks) customized section by section as on their screen (see LegalModelController), through the same LegalModelCustomizer: the bundle's wording kept live, only what is hidden, rewritten, moved or added stored, for the editor's role
class LegalModelTools
{
    public function __construct(
        private readonly BlockRepository $blockRepository,
        private readonly BlockLocationRegistry $locationRegistry,
        private readonly LegalModelCatalog $catalog,
        private readonly LegalModelCustomizer $customizer,
        private readonly LegalModelPlaceholders $placeholders,
        private readonly BlockCacheInvalidator $cacheInvalidator,
        private readonly EntityManagerInterface $entityManager,
        private readonly SiteLocales $siteLocales,
        private readonly McpGuard $guard,
    ) {
    }

    /** @return iterable<McpTool> */
    public function getMcpTools(): iterable
    {
        yield new McpTool('ui_legal_models', 'Legal documents', 'The legal documents of the site, each a legal_model block, with where it is shown, its model and how many of its sections are hidden, rewritten, added or drifted from a bundle update.', $this->list(...));
        yield new McpTool('ui_legal_model_get', 'Legal document', 'A legal document in one language, section by section in its order, each with its id, parent, title, text as it stands (%markers% kept), hidden, rewritten and drifted flags, then the sections added of the site\'s own and the %markers% a text may use.', $this->get(...));
        yield new McpTool('ui_legal_model_customize', 'Customize a legal document', 'In one language: hides or shows sections, rewrites some or gives them back the bundle\'s wording, adds, rewrites, places first or removes sections of the site\'s own; what is left untouched keeps following the bundle. Seen on the site at once.', $this->customize(...), true);
    }

    // Every legal document of the site with where it is shown and what its customization holds
    /** @return list<array<string, mixed>> */
    public function list(): array
    {
        $this->allowed();
        $blocks = $this->blockRepository->findByKind('legal_model');
        $locations = $this->locationRegistry->getLocations($blocks);

        return array_map(function (Block $block) use ($locations): array {
            $model = (string) ($block->getData()['model'] ?? '');
            $customization = self::customization($block);
            $location = $locations[(int) $block->getId()] ?? null;

            return [
                'block' => $block->getId(),
                'model' => $model,
                'location' => $location['label'] ?? null,
                'url' => $location['url'] ?? null,
                'hidden' => \count((array) ($customization['hidden'] ?? [])),
                'rewritten' => $this->customizer->overriddenCount($customization),
                'added' => \count((array) ($customization['extra'] ?? [])),
                'drifted' => $this->catalog->has($model) ? \count($this->customizer->drifted($model, $customization)) : 0,
            ];
        }, $blocks);
    }

    // A legal document's sections in one language, as its screen lists them
    /**
     * @param int     $block  id of the legal_model block, as ui_legal_models gives it
     * @param ?string $locale language read, the site's default when none
     *
     * @return array<string, mixed>
     */
    public function get(int $block, ?string $locale = null): array
    {
        $found = $this->found($block);
        $locale = $this->locale($locale);
        $model = (string) $found->getData()['model'];
        $customization = self::customization($found);
        $form = $this->customizer->toFormData($this->customizer->units($model, $locale), $customization, $locale);
        $overrides = LegalModelRenderer::overridesByLocale((array) ($customization['overrides'] ?? []))[$locale] ?? [];
        $drifted = $this->customizer->drifted($model, $customization, $locale);
        $positions = (array) ($customization['positions'] ?? []);

        return [
            'block' => $found->getId(),
            'model' => $model,
            'locale' => $locale,
            'sections' => array_map(fn (array $row): array => [
                'id' => $row['id'],
                'parent' => $this->customizer->scopeOf($row['id']),
                'title' => $row['title'],
                'content' => $row['content'],
                'hidden' => $row['hidden'],
                'rewritten' => isset($overrides[$row['id']]),
                'drifted' => isset($drifted[$row['id']]),
            ], $form['units']),
            'added' => array_map(static fn (array $row): array => [...$row, 'first' => ($positions[$row['id']] ?? 0) < 0], $form['extra']),
            'markers' => array_map(static fn (string $slug): string => '%' . $slug . '%', $this->placeholders->slugs()),
        ];
    }

    // The customization changed as the screen would store it, only what is named moving, then the document read back
    /**
     * @param int                                                                                       $block    id of the legal_model block
     * @param ?string                                                                                   $locale   language written, the site's default when none
     * @param list<string>                                                                              $hide     ids of the bundle's sections to hide
     * @param list<string>                                                                              $show     ids of hidden sections to show again
     * @param array<string, array{title?: string, content?: string}>                                    $rewrite  the bundle's sections rewritten in this language, by id, a title or content left out kept
     * @param list<string>                                                                              $restore  ids of rewritten sections given back the bundle's wording in this language
     * @param list<array{id?: string, parent?: string, title?: string, content?: string, first?: bool}> $sections sections of the site's own, added without an id, rewritten with one; parent the id of the bundle's section it sits in, first putting a top-level one ahead of the bundle's
     * @param list<string>                                                                              $remove   ids of sections of the site's own to remove
     *
     * @return array<string, mixed>
     */
    public function customize(int $block, ?string $locale = null, array $hide = [], array $show = [], array $rewrite = [], array $restore = [], array $sections = [], array $remove = []): array
    {
        $found = $this->found($block);
        $locale = $this->locale($locale);
        $data = $found->getData();
        $customization = self::customization($found);
        $units = $this->customizer->units((string) $data['model'], $locale);
        $form = $this->customizer->toFormData($units, $customization, $locale);
        $rewrite = array_map(self::cleaned(...), $rewrite);
        $sections = array_map(self::cleaned(...), $sections);

        $form['units'] = $this->changedUnits($form['units'], $units, [...$hide, ...$show, ...array_keys($rewrite), ...$restore], $hide, $show, $rewrite, $restore);
        [$form['extra'], $first] = $this->changedExtra($form['extra'], $units, $sections, $remove);

        $new = $this->customizer->toCustomization($form, $units, $locale, $customization);
        $found->setData($this->customizer->apply($data, self::placed($new, $first)));
        $this->entityManager->flush();
        // The rendered block is cached per (block, locale) and the delta changes what it renders
        $this->cacheInvalidator->invalidateAll();

        return $this->get($block, $locale);
    }

    // The editor's role, as on the screen
    private function allowed(): void
    {
        $this->guard->role('site-role-editor', 'This account may not customize the legal documents.');
    }

    // A legal_model block by its id, the role checked first, one whose model the bundle no longer ships refused as its screen refuses it
    private function found(int $id): Block
    {
        $this->allowed();
        $block = $this->blockRepository->find($id);
        if (!$block instanceof Block || 'legal_model' !== $block->getKind()) {
            throw new ToolCallException(sprintf('No legal document %d: read ui_legal_models.', $id));
        }
        if (!$this->catalog->has((string) ($block->getData()['model'] ?? ''))) {
            throw new ToolCallException(sprintf('The legal document %d uses a model the bundle no longer ships: pick another one on its block.', $id));
        }

        return $block;
    }

    // A language the site offers, its default when none is given
    private function locale(?string $locale): string
    {
        if (null === $locale || '' === $locale) {
            return $this->siteLocales->getDefaultLocale();
        }
        if (!\in_array($locale, $this->siteLocales->all(), true)) {
            throw new ToolCallException(sprintf('The site does not offer "%s": %s.', $locale, implode(', ', $this->siteLocales->all())));
        }

        return $locale;
    }

    /** @return array<string, mixed> */
    private static function customization(Block $block): array
    {
        return (array) ($block->getData()['customization'] ?? []);
    }

    // The screen's rows of the bundle's sections with the changes named, an id the model does not hold refused before anything is written
    /**
     * @param list<string> $named
     * @param list<string> $hide
     * @param list<string> $show
     * @param list<string> $restore
     */
    private function changedUnits(array $rows, array $units, array $named, array $hide, array $show, array $rewrite, array $restore): array
    {
        $byId = array_column($units, null, 'id');
        $unknown = array_diff($named, array_keys($byId));
        if ([] !== $unknown) {
            throw new ToolCallException(sprintf('No section "%s" in this document: read ui_legal_model_get.', implode('", "', $unknown)));
        }

        return array_map(static function (array $row) use ($byId, $hide, $show, $rewrite, $restore): array {
            $id = $row['id'];
            $restored = \in_array($id, $restore, true);

            return [
                ...$row,
                'hidden' => \in_array($id, $hide, true) || ($row['hidden'] && !\in_array($id, $show, true)),
                'title' => (string) ($rewrite[$id]['title'] ?? ($restored ? $byId[$id]['title'] : $row['title'])),
                'content' => (string) ($rewrite[$id]['content'] ?? ($restored ? $byId[$id]['html'] : $row['content'])),
            ];
        }, $rows);
    }

    // The screen's rows of the site's own sections with the changes named, and the ids asked first: a new one gets its id here so it can be placed
    /**
     * @param list<array<string, mixed>> $sections
     * @param list<string>               $remove
     *
     * @return array{0: list<array<string, string>>, 1: array<string, bool>}
     */
    private function changedExtra(array $rows, array $units, array $sections, array $remove): array
    {
        $byId = array_column($rows, null, 'id');
        $first = [];
        foreach ($sections as $section) {
            $id = (string) ($section['id'] ?? '');
            if ('' !== $id && !isset($byId[$id])) {
                throw new ToolCallException(sprintf('No section of the site\'s own "%s": add it without an id.', $id));
            }
            $id = '' !== $id ? $id : uniqid('extra-');
            $parent = (string) ($section['parent'] ?? $byId[$id]['parent'] ?? '');
            $this->checkParent($parent, $units, (bool) ($section['first'] ?? false));
            $byId[$id] = [
                'id' => $id,
                'parent' => $parent,
                'title' => (string) ($section['title'] ?? $byId[$id]['title'] ?? ''),
                'content' => (string) ($section['content'] ?? $byId[$id]['content'] ?? ''),
            ];
            if (isset($section['first'])) {
                $first[$id] = (bool) $section['first'];
            }
        }

        $unknown = array_diff($remove, array_keys($byId));
        if ([] !== $unknown) {
            throw new ToolCallException(sprintf('No section of the site\'s own "%s" to remove: read ui_legal_model_get.', implode('", "', $unknown)));
        }

        return [array_values(array_diff_key($byId, array_flip($remove))), $first];
    }

    // A content without the style attributes the screen's TrixEditorType strips too, which the CSP would block on the page
    private static function cleaned(array $row): array
    {
        if (isset($row['content'])) {
            $row['content'] = (string) new StripInlineStyleTransformer()->reverseTransform((string) $row['content']);
        }

        return $row;
    }

    // A parent is one of the bundle's top-level sections, and only a top-level section of the site's own is placed first
    private function checkParent(string $parent, array $units, bool $first): void
    {
        if ('' === $parent) {
            return;
        }
        if ($first) {
            throw new ToolCallException('Only a section without a parent is placed first.');
        }
        if (!\in_array($parent, array_column($units, 'id'), true) || '' !== $this->customizer->scopeOf($parent)) {
            throw new ToolCallException(sprintf('No top-level section "%s" to hold it: read ui_legal_model_get.', $parent));
        }
    }

    // The delta with the sections asked first ranked ahead of the bundle's (LegalModelRenderer::reorder() sorts a negative position before every unit), those asked back to their place unranked
    /** @param array<string, bool> $first */
    private static function placed(array $customization, array $first): array
    {
        $kept = array_column((array) ($customization['extra'] ?? []), 'id');
        $positions = (array) ($customization['positions'] ?? []);
        foreach ($first as $id => $isFirst) {
            unset($positions[$id]);
            if ($isFirst && \in_array($id, $kept, true)) {
                $positions[$id] = -1;
            }
        }

        return array_filter([...$customization, 'positions' => $positions]);
    }
}
