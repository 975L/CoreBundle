<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Twig;

use c975L\UiBundle\Controller\MediaController;
use c975L\UiBundle\Entity\Media;
use c975L\UiBundle\Listener\VichPdfThumbnailListener;
use Symfony\Component\Asset\Packages;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Attribute\AsTwigFunction;

class DocumentExtension
{
    public function __construct(
        #[Autowire(param: 'kernel.project_dir')]
        private readonly string $projectDir,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly Packages $packages,
    ) {
    }

    // Looks only at the path VichPdfThumbnailListener writes; null when no thumbnail exists under public/ or for members-only documents (see getThumbnailUrl())
    #[AsTwigFunction('document_thumbnail_path')]
    public function getThumbnailPath(Media $media): ?string
    {
        $filename = (string) $media->getFilename();
        if ('' === $filename || $media->isMembersOnly()) {
            return null;
        }

        $webpFilename = VichPdfThumbnailListener::toWebpPath($filename);

        return file_exists($this->projectDir . '/public/' . $webpFilename) ? $webpFilename : null;
    }

    // Thumbnail url: public, or MediaController's route for members-only documents, showing a lock to others; reads disk only as blocks are cached; null if none
    #[AsTwigFunction('document_thumbnail_url')]
    public function getThumbnailUrl(Media $media): ?string
    {
        if (!$media->isMembersOnly()) {
            $path = $this->getThumbnailPath($media);

            return null === $path ? null : $this->packages->getUrl($path);
        }

        $filename = (string) $media->getFilename();
        if ('' === $filename || null === $media->getId() || !file_exists($this->projectDir . '/' . Media::MEMBERS_ONLY_DIRECTORY . '/' . VichPdfThumbnailListener::toWebpPath($filename))) {
            return null;
        }

        return $this->urlGenerator->generate(MediaController::THUMBNAIL_ROUTE, ['id' => $media->getId()]);
    }
}
