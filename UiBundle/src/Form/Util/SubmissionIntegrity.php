<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Form\Util;

// Detects a submission truncated by max_input_vars, to be refused since its missing collections would read as emptied and delete rows
/**
 * @author Laurent Marquet <laurent.marquet@laposte.net>
 * @copyright 2026 975L <contact@975l.com>
 */
final class SubmissionIntegrity
{
    // At PHP's variable limit a submission counts as truncated, refusing a rare complete one rather than silently deleting
    /** @param array<mixed> $submitted the whole request body, not one field's own sub-array */
    public static function isTruncated(array $submitted, ?int $limit = null): bool
    {
        $limit ??= (int) ini_get('max_input_vars');

        // Unlimited, or an ini PHP could not read: nothing to compare against
        if ($limit <= 0) {
            return false;
        }

        return self::countVariables($submitted, $limit) >= $limit;
    }

    // Counts the leaves PHP itself counted while parsing, stopping at the limit rather than walking a whole deeply nested body to answer a question already settled
    private static function countVariables(array $values, int $stopAt): int
    {
        $count = 0;

        foreach ($values as $value) {
            $count += is_array($value) ? self::countVariables($value, $stopAt - $count) : 1;

            if ($count >= $stopAt) {
                return $count;
            }
        }

        return $count;
    }
}
