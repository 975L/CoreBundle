<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Twig;

use c975L\UiBundle\Service\MindMapLayout;
use Twig\Attribute\AsTwigFunction;

// Hands the mind_map block its layout, and any other drawing of it (a slide, a printed sheet) the same one
class MindMapExtension
{
    public function __construct(
        private readonly MindMapLayout $layout,
    ) {
    }

    // The branches of a mind map with their positions and their leaves', ready to be drawn
    /**
     * @param list<array{label?: ?string, leaves?: ?string}> $branches
     *
     * @return list<array<string, mixed>>
     */
    #[AsTwigFunction('ui_mind_map_layout')]
    public function layout(array $branches): array
    {
        return $this->layout->layout($branches);
    }

    // The lines of the centre of a mind map
    /** @return list<string> */
    #[AsTwigFunction('ui_mind_map_root_lines')]
    public function rootLines(string $root): array
    {
        return MindMapLayout::rootLines($root);
    }
}
