<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Form\Util;

use Symfony\Component\HttpFoundation\File\UploadedFile;

// Splits multi-file uploads into "medias" entries shaped like manual rows, so they are processed alike
final class MultiUploadMerger
{
    public function __construct()
    {
    }

    // $withName fills each entry's "name" from the filename, else download cards all show the block's label
    public static function merge(array $medias, array $files, bool $withName = false): array
    {
        $position = count($medias);
        $nextKey = 0;
        foreach (array_keys($medias) as $key) {
            if (is_numeric($key)) {
                $nextKey = max($nextKey, (int) $key + 1);
            }
        }

        foreach ($files as $file) {
            if (!$file instanceof UploadedFile) {
                continue;
            }
            $medias[$nextKey] = [
                'file' => ['file' => $file],
                'position' => (string) $position,
            ];
            if ($withName) {
                $medias[$nextKey]['name'] = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            }
            ++$nextKey;
            ++$position;
        }

        return $medias;
    }
}
