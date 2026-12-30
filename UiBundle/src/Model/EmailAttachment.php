<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Model;

// Email attachment as bytes, since documents are often generated on the fly; attached, not linked, for a durable medium
final readonly class EmailAttachment
{
    public function __construct(
        // What the recipient sees the file called, extension included
        public string $filename,
        // The file itself
        public string $content,
        public string $contentType = 'application/pdf',
    ) {
    }
}
