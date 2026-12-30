<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Service;

use c975L\UiBundle\Entity\Block;

// All in-page anchors of blocks as "fragment => label", nested slots included, shared by MenuLinkType and MenuExtension
class BlockAnchorCollector
{
    // Kinds whose rendered id prefixes the slug instead of using it as-is (see Article.html.twig's id="article-{slug}")
    private const array SLUG_PREFIXES = ['article' => 'article-'];

    // @param iterable<Block> $blocks @return array<string, string>
    public function collect(iterable $blocks): array
    {
        $anchors = [];
        foreach ($blocks as $block) {
            $anchor = $this->anchor($block);
            if (null !== $anchor) {
                $anchors[$anchor['fragment']] = $anchor['label'];
            }

            $anchors += $this->collect($block->getSlots());
        }

        return $anchors;
    }

    // The fragment (HTML id) a block is reachable at, plus the label naming it - null when it declares no anchor at all @return array{fragment: string, label: string}|null
    private function anchor(Block $block): ?array
    {
        $data = $block->getData();
        $anchor = trim((string) ($data['anchor'] ?? ''));
        $slug = trim((string) ($data['slug'] ?? ''));

        if ('' === $anchor && '' === $slug) {
            return null;
        }

        // "anchor" renders as "<anchor>-<blockId>" to stay unique, while an auto-derived "slug" renders as-is
        return [
            'fragment' => '' !== $anchor
                ? $anchor . '-' . $block->getId()
                : (self::SLUG_PREFIXES[$block->getKind()] ?? '') . $slug,
            'label' => $this->label($data, '' !== $anchor ? $anchor : $slug),
        ];
    }

    // Block title, else eyebrow, else anchor, with markup stripped since Trix titles carry inline tags
    private function label(array $data, string $fallback): string
    {
        foreach (['title', 'eyebrow'] as $key) {
            // Tags become spaces, then entities decode, never before, else typed "&lt;b&gt;" would become a tag
            $plain = html_entity_decode((string) preg_replace('/<[^>]*>/', ' ', (string) ($data[$key] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8');

            // Runs of whitespace collapse, U+00A0 included since "\s" doesn't cover it: stripping alone would weld the two lines of a "Marre<br>des radars" title into "Marredes radars"
            $label = trim((string) preg_replace('/[\s\x{00A0}]+/u', ' ', $plain));
            if ('' !== $label) {
                return $label;
            }
        }

        return $fallback;
    }
}
