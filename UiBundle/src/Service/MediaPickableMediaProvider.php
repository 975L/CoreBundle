<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Service;

use c975L\UiBundle\Contract\PickableMediaProviderInterface;
use c975L\UiBundle\Entity\Media;
use c975L\UiBundle\Model\PickableMedia;
use c975L\UiBundle\Repository\MediaRepository;
use Symfony\Contracts\Translation\TranslatableInterface;
use Vich\UploaderBundle\Templating\Helper\UploaderHelperInterface;

use function Symfony\Component\Translation\t;

// Offers the media library's pictures and videos to another bundle - a social post taking one of them - each file as the web server serves it, no content of its own to hold
class MediaPickableMediaProvider implements PickableMediaProviderInterface
{
    public function __construct(
        private readonly MediaRepository $mediaRepository,
        private readonly UploaderHelperInterface $uploaderHelper,
    ) {
    }

    public function getPickableMediaLabel(): TranslatableInterface
    {
        return t('label.media_library', [], 'ui');
    }

    public function findPickableMedia(string $search, int $limit): array
    {
        $pickable = [];
        foreach ($this->mediaRepository->findPickable($search, $limit) as $media) {
            $path = ltrim((string) $this->uploaderHelper->asset($media), '/');
            if ('' !== $path) {
                $pickable[] = new PickableMedia(path: $path, title: $this->title($media), mimeType: (string) $media->getMimeType(), thumbnailPath: str_starts_with((string) $media->getMimeType(), 'image/') ? $path : null);
            }
        }

        return $pickable;
    }

    // The alt text, else the caption, else the name, else the file's own name
    private function title(Media $media): string
    {
        foreach ([$media->getAlt(), $media->getLabel(), $media->getName()] as $title) {
            if (null !== $title && '' !== trim($title)) {
                return trim($title);
            }
        }

        return basename((string) $media->getFilename());
    }
}
