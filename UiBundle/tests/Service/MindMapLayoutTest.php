<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Service;

use c975L\UiBundle\Service\MindMapLayout;
use PHPUnit\Framework\TestCase;

class MindMapLayoutTest extends TestCase
{
    // Checks the branches sit on a ring around the centre, the first one on top, their leaves fanned out beyond them, and an empty branch dropped
    public function testLayout(): void
    {
        $branches = new MindMapLayout()->layout([
            ['label' => 'item-1', 'leaves' => "leaf-1\n\nleaf-2"],
            ['label' => ' ', 'leaves' => 'leaf-3'],
            ['label' => 'item-2', 'leaves' => ''],
        ]);

        $this->assertCount(2, $branches);
        $this->assertSame('item-1', $branches[0]['label']);
        $this->assertEqualsWithDelta(MindMapLayout::WIDTH / 2, $branches[0]['x'], 0.1);
        $this->assertLessThan(MindMapLayout::HEIGHT / 2, $branches[0]['y']);
        $this->assertSame(['leaf-1', 'leaf-2'], array_column($branches[0]['leaves'], 'text'));
        $this->assertLessThan($branches[0]['y'], $branches[0]['leaves'][0]['y']);
        $this->assertSame([], $branches[1]['leaves']);
    }

    // Checks the leaves of a branch on top lean away from each other, only the one right on the axis being centred
    public function testTopLeavesDoNotOverlap(): void
    {
        $layout = new MindMapLayout();

        $this->assertSame(['end', 'start'], array_column($layout->layout([['label' => 'item-1', 'leaves' => "leaf-1\nleaf-2"]])[0]['leaves'], 'anchor'));
        $this->assertSame(['end', 'middle', 'start'], array_column($layout->layout([['label' => 'item-1', 'leaves' => "leaf-1\nleaf-2\nleaf-3"]])[0]['leaves'], 'anchor'));
    }

    // Checks a long leaf is wrapped on lines centred on its dot, a short one keeping a single line beside it
    public function testLongLeafWrapped(): void
    {
        $leaves = new MindMapLayout()->layout([['label' => 'item-1', 'leaves' => "leaf-1\nleaf-2 of a long text to wrap"]])[0]['leaves'];

        $this->assertSame(['leaf-1'], $leaves[0]['lines']);
        $this->assertSame(['leaf-2 of a long', 'text to wrap'], $leaves[1]['lines']);
        $this->assertEqualsWithDelta($leaves[1]['y'] + 7 - MindMapLayout::LINE_HEIGHT / 2, $leaves[1]['textY'], 0.1);
        $this->assertEqualsWithDelta($leaves[1]['x'] + 12, $leaves[1]['textX'], 0.1);
    }

    // Checks the leaves of a crowded fan on top, leaning the same side, keep a line apart
    public function testCrowdedLeavesSpread(): void
    {
        $leaves = new MindMapLayout()->layout([['label' => 'item-1', 'leaves' => "leaf-1\nleaf-2\nleaf-3\nleaf-4"]])[0]['leaves'];

        foreach (['end' => [0, 1], 'start' => [2, 3]] as [$first, $second]) {
            $this->assertGreaterThanOrEqual(MindMapLayout::LINE_HEIGHT, abs($leaves[$first]['textY'] - $leaves[$second]['textY']));
        }
    }

    // Checks the words of a text are gathered on lines of the given length, a longer word keeping a line of its own, and a long centre wrapped
    public function testWrap(): void
    {
        $this->assertSame(['item-1 item-2', 'item-3'], MindMapLayout::wrap(' item-1  item-2 item-3 ', 13));
        $this->assertSame(['item-1-longer', 'item-2'], MindMapLayout::wrap('item-1-longer item-2', 6));
        $this->assertSame([], MindMapLayout::wrap('  ', 6));
        $this->assertSame(['item-1 :', "item-2\u{a0}+\u{a0}S"], MindMapLayout::wrap('item-1 : item-2 + S', 12));
        $this->assertSame(['item-1 item-2', 'item-3'], MindMapLayout::rootLines('item-1 item-2 item-3'));
        $this->assertSame(['item-1'], MindMapLayout::rootLines('item-1'));
    }

    // Checks a branch keeps six leaves at most
    public function testLeaves(): void
    {
        $this->assertCount(6, MindMapLayout::leaves(implode("\n", range(1, 9))));
    }
}
