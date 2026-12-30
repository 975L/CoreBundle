<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Assets;

use c975L\UiBundle\Service\MindMapLayout;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// Every mind map node position needs its data-order rule, since nonced style-src drops style attributes and missing ones appear all at once
class MindMapOrderTest extends TestCase
{
    /** @return array<string, array{string}> */
    public static function stylesheetProvider(): array
    {
        return [
            'styles.css' => ['styles.css'],
            'styles.min.css' => ['styles.min.css'],
        ];
    }

    // A rule for the last node of a full star, and none beyond
    #[DataProvider('stylesheetProvider')]
    public function testEveryNodeOfAFullStarHasItsOrder(string $file): void
    {
        $css = preg_replace('/\s+/', '', (string) file_get_contents(__DIR__ . '/../../public/css/' . $file));
        $last = MindMapLayout::MAX_BRANCHES * (1 + MindMapLayout::MAX_LEAVES);

        $this->assertMatchesRegularExpression(sprintf('/\\.mind-map__node\\[data-order="%d"\\]\\{--order:%d;?\\}/', $last, $last), $css);
        $this->assertStringNotContainsString(sprintf('[data-order="%d"]', $last + 1), $css);
    }
}
