<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Twig;

use c975L\UiBundle\Service\MindMapLayout;
use c975L\UiBundle\Twig\MindMapExtension;
use PHPUnit\Framework\TestCase;

class MindMapExtensionTest extends TestCase
{
    // The template and any other drawing of the map (a slide, a printed sheet) read the very layout the service computes
    public function testLayoutIsTheServiceOne(): void
    {
        $branches = [['label' => 'item-1', 'leaves' => "leaf-1\nleaf-2"], ['label' => ' ', 'leaves' => 'leaf-3']];

        $this->assertSame(new MindMapLayout()->layout($branches), new MindMapExtension(new MindMapLayout())->layout($branches));
    }

    // The centre is wrapped the way the service wraps it
    public function testRootLinesAreTheServiceOnes(): void
    {
        $this->assertSame(['item-1 item-2', 'item-3'], new MindMapExtension(new MindMapLayout())->rootLines('item-1 item-2 item-3'));
    }
}
