<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Service;

use Symfony\Component\HttpFoundation\BinaryFileResponse;

interface PrivateFileResponseFactoryInterface
{
    // Builds the attachment response of a private file given by absolute path, null if missing
    /**
     * @param string $absoluteFilePath absolute path on disk, outside the public directory
     * @param string $downloadFilename the name the browser saves the file under
     */
    public function createDownloadResponse(string $absoluteFilePath, string $downloadFilename): ?BinaryFileResponse;

    // Builds the inline response of a private file, marked private so no shared cache serves a paid asset, null if missing
    /**
     * @param string      $absoluteFilePath absolute path on disk, outside the public directory
     * @param string|null $filename         the name carried in the disposition, the file's own when null
     */
    public function createInlineResponse(string $absoluteFilePath, ?string $filename = null): ?BinaryFileResponse;
}
