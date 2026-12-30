<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Service;

use c975L\UiBundle\Entity\Media;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

// Blank width and height fields keep the auto-detected size rather than writing null
class MediaDimensionsFiller
{
    public function __construct(
        private readonly ImageDimensionsReader $imageDimensionsReader,
        #[Autowire(param: 'kernel.project_dir')]
        private readonly string $projectDir,
    ) {
    }

    // A value typed by the admin always wins, including a width alone (height left blank to keep the ratio): that's a deliberate pair, so a single filled field is enough to leave the media untouched
    public function fillIfBlank(Media $media): void
    {
        if ('' !== (string) $media->getWidth() || '' !== (string) $media->getHeight()) {
            return;
        }

        // Reads the previous file, as a new upload isn't stored until flush, when values are overwritten
        $dimensions = $this->imageDimensionsReader->read($this->projectDir . '/public/' . $media->getFilename());
        if (null === $dimensions) {
            return;
        }

        $media->setWidth((string) $dimensions['width']);
        $media->setHeight((string) $dimensions['height']);
    }
}
