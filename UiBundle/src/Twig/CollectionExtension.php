<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

// Dependency-free since Twig builds every Extension on each request; CollectionRuntime and its query are built lazily on first collection_render_items() call
class CollectionExtension extends AbstractExtension
{
    #[\Override]
    public function getFunctions(): array
    {
        return [
            new TwigFunction('collection_render_items', [CollectionRuntime::class, 'renderItems']),
            new TwigFunction('collection_render_entry', [CollectionRuntime::class, 'renderEntry']),
        ];
    }
}
