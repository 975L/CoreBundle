<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Contract;

// Lets bundles hand their own PDFs to PdfThumbnailHealthCheckProvider, else their failed thumbnails go unnoticed
interface PdfDocumentSourceInterface
{
    // Every PDF served: "filename" relative to public/ as stored (see toWebpPath()), "label" and "editUrl" (null if none)
    /** @return list<array{filename: string, label: string, editUrl: ?string}> */
    public function getPdfDocuments(): array;
}
