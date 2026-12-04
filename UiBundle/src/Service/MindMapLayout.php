<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Service;

// Lays a mind map out as a star: its centre in the middle, the branches on an inner ring and their leaves fanned out on an outer one, the side each label leans to following the angle so that no text runs into the centre nor into its neighbour, only a leaf right on the vertical axis being centred, a long leaf or centre wrapped on lines so it stays inside the drawing
class MindMapLayout
{
    public const int WIDTH = 960;
    public const int HEIGHT = 600;

    public const int LINE_HEIGHT = 24;
    public const int ROOT_LINE_HEIGHT = 30;

    // The most branches and leaves of a branch the star holds without overlapping, which sass/_mind-map.scss numbers its nodes up to
    public const int MAX_BRANCHES = 8;
    public const int MAX_LEAVES = 6;

    private const array BRANCH_RADIUS = [220, 160];
    private const array LEAF_RADIUS = [370, 255];
    private const int LEAF_LINE_LENGTH = 18;
    private const int ROOT_LINE_LENGTH = 14;
    private const int LEAF_GAP = 12;
    private const int LINE_GAP = 6;

    // The branches with their position and their leaves' positions, ready to be drawn
    /**
     * @param list<array{label?: ?string, leaves?: ?string}> $branches
     *
     * @return list<array{label: string, x: float, y: float, leaves: list<array{text: string, lines: list<string>, x: float, y: float, anchor: string, textX: float, textY: float}>}>
     */
    public function layout(array $branches): array
    {
        $branches = array_values(array_filter($branches, static fn (array $branch): bool => '' !== trim((string) ($branch['label'] ?? ''))));
        $count = \count($branches);
        $laid = [];
        foreach ($branches as $i => $branch) {
            $angle = -M_PI / 2 + $i * 2 * M_PI / max(1, $count);
            $leaves = self::leaves((string) ($branch['leaves'] ?? ''));
            // The fan of a branch never reaches its neighbours' own
            $step = min(0.32, 2 * M_PI / max(1, $count) * 0.75 / max(1, \count($leaves)));
            $laid[] = [
                'label' => trim((string) $branch['label']),
                'x' => self::x($angle, self::BRANCH_RADIUS[0]),
                'y' => self::y($angle, self::BRANCH_RADIUS[1]),
                'leaves' => self::spread(array_map(static function (string $text, int $k) use ($angle, $step, $leaves): array {
                    $leafAngle = $angle + ($k - (\count($leaves) - 1) / 2) * $step;

                    return self::leaf($text, self::x($leafAngle, self::LEAF_RADIUS[0]), self::y($leafAngle, self::LEAF_RADIUS[1]), cos($leafAngle));
                }, $leaves, array_keys($leaves))),
            ];
        }

        return $laid;
    }

    // The lines of the centre, wrapped so its pill never reaches the branches beside it
    /** @return list<string> */
    public static function rootLines(string $root): array
    {
        return self::wrap($root, self::ROOT_LINE_LENGTH);
    }

    // The words of a text gathered on lines of a given length at most, a single longer word keeping a line of its own, and a shortcut such as Ctrl + S never cut
    /** @return list<string> */
    public static function wrap(string $text, int $length): array
    {
        $lines = [];
        $text = preg_replace('/\s*\+\s*/u', "\u{a0}+\u{a0}", trim($text)) ?? $text;
        foreach (preg_split('/[ \t\r\n]+/', $text, -1, \PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
            $last = array_key_last($lines);
            if (null !== $last && mb_strlen($lines[$last] . ' ' . $word) <= $length) {
                $lines[$last] .= ' ' . $word;
                continue;
            }
            $lines[] = $word;
        }

        return $lines;
    }

    // A leaf with its dot, the side its text leans to and where its first line starts, a text of several lines centred on its dot, or stacked away from the centre when it sits on the vertical axis
    /** @return array{text: string, lines: list<string>, x: float, y: float, anchor: string, textX: float, textY: float} */
    private static function leaf(string $text, float $x, float $y, float $cos): array
    {
        $lines = self::wrap($text, self::LEAF_LINE_LENGTH);
        $extra = (\count($lines) - 1) * self::LINE_HEIGHT;
        $anchor = abs($cos) < 0.05 ? 'middle' : ($cos > 0 ? 'start' : 'end');
        $textY = match (true) {
            'middle' !== $anchor => $y + 7 - $extra / 2,
            $y < self::HEIGHT / 2 => $y - 14 - $extra,
            default => $y + 28,
        };

        return [
            'text' => $text,
            'lines' => $lines,
            'x' => $x,
            'y' => $y,
            'anchor' => $anchor,
            'textX' => match ($anchor) {
                'start' => $x + self::LEAF_GAP,
                'end' => $x - self::LEAF_GAP,
                default => $x,
            },
            'textY' => $textY,
        ];
    }

    // The leaves of a branch leaning to the same side moved apart, top to bottom, so that no text runs into the one above it, as on a branch on top or at the bottom whose fan is nearly flat
    /**
     * @param list<array{text: string, lines: list<string>, x: float, y: float, anchor: string, textX: float, textY: float}> $leaves
     *
     * @return list<array{text: string, lines: list<string>, x: float, y: float, anchor: string, textX: float, textY: float}>
     */
    private static function spread(array $leaves): array
    {
        $order = array_keys($leaves);
        usort($order, static fn (int $a, int $b): int => $leaves[$a]['textY'] <=> $leaves[$b]['textY']);
        $bottom = [];
        foreach ($order as $k) {
            $anchor = $leaves[$k]['anchor'];
            $shift = isset($bottom[$anchor]) ? max(0, $bottom[$anchor] - $leaves[$k]['textY']) : 0;
            $leaves[$k]['y'] += $shift;
            $leaves[$k]['textY'] += $shift;
            $bottom[$anchor] = $leaves[$k]['textY'] + \count($leaves[$k]['lines']) * self::LINE_HEIGHT + self::LINE_GAP;
        }

        return $leaves;
    }

    // The leaves of a branch, one per line, empty ones dropped
    /** @return list<string> */
    public static function leaves(string $text): array
    {
        $lines = array_values(array_filter(array_map(trim(...), preg_split('/\R/u', $text) ?: []), static fn (string $line): bool => '' !== $line));

        return \array_slice($lines, 0, self::MAX_LEAVES);
    }

    // The abscissa of a point at an angle on a ring of the drawing
    private static function x(float $angle, int $radius): float
    {
        return round(self::WIDTH / 2 + cos($angle) * $radius, 1);
    }

    // The ordinate of a point at an angle on a ring of the drawing
    private static function y(float $angle, int $radius): float
    {
        return round(self::HEIGHT / 2 + sin($angle) * $radius, 1);
    }
}
