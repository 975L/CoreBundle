<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Management;

// Resolves manifest file paths inside its files folder, checked by all importers since uploads are untrusted
final class ArchivePath
{
    // Real path of $relative under $filesDir, null for absolute, "..", NUL, missing or symlink escapes
    public static function resolve(string $filesDir, mixed $relative): ?string
    {
        if (!\is_string($relative) || '' === $relative || str_starts_with($relative, '/') || str_contains($relative, "\0") || \in_array('..', explode('/', str_replace('\\', '/', $relative)), true)) {
            return null;
        }

        $root = realpath($filesDir);
        $path = realpath($filesDir . '/' . $relative);

        return false !== $root && false !== $path && is_file($path) && str_starts_with($path, $root . '/') ? $path : null;
    }
}
