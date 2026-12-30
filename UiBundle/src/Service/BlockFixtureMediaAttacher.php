<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Service;

use c975L\UiBundle\Entity\Block;
use c975L\UiBundle\Entity\Media;
use c975L\UiBundle\Registry\BlockRegistry;
use c975L\UiBundle\Registry\PlaceholderMediaRegistry;

// Attaches app-declared placeholder media to unsaved showcase blocks, rendering without media when none
class BlockFixtureMediaAttacher
{
    // reset() it at the start of every request/loop building several blocks, so the rotation restarts at the same photo each time
    private int $photoCursor = 0;

    // The registry is optional so an app - or a test - building this by hand keeps working
    public function __construct(
        private readonly BlockRegistry $registry,
        private readonly ?PlaceholderMediaRegistry $placeholderMedia = null,
    ) {
    }

    public function reset(): void
    {
        $this->photoCursor = 0;
    }

    // A $variant may ask for a different image count than the kind's default, stopping short when the app has no more
    private function attachImages(Block $block, int $count): void
    {
        for ($i = 0; $i < $count; ++$i) {
            $image = $this->nextPlaceholderImage();
            if (null === $image) {
                return;
            }

            $block->addMedia($image);
        }
    }

    // Whether this kind and variant is one a placeholder video belongs to
    private function wantsVideo(string $kind, string $variant): bool
    {
        return 'freeflow' !== $variant && ('hero' !== $kind || 'video' === $variant);
    }

    // Every placeholder is null as long as the app declares none, the block then simply rendering without that media rather than with a broken one
    private function attachOne(Block $block, ?Media $media): void
    {
        if (null !== $media) {
            $block->addMedia($media);
        }
    }

    public function attach(Block $block, string $kind, string $variant = ''): void
    {
        if ('portfolio_grid' === $kind) {
            // "Miniature" is the variant demonstrating the zoom, which only fires on a project carrying no url
            foreach ($this->placeholderPortfolioProjects('Miniature' !== $variant) as $project) {
                $block->addMedia($project);
            }

            return;
        }

        // A kind can list several video mimetypes ("video/mp4,video/webm...", see the "video" kind) - that's one accepted upload, not one placeholder each
        $videoAttached = false;

        // Every placeholder below is null as long as the app declares none, the block then simply rendering without that media rather than with a broken one
        foreach ($this->registry->getMediaTypes($kind) as $mediaType) {
            if (str_starts_with($mediaType, 'image/')) {
                $this->attachImages($block, $this->imageCount($kind, $variant));
            }

            // Skipped for "freeflow"; for "hero" a video replaces the whole layout so only its "video" variant gets one
            if (!$videoAttached && str_starts_with($mediaType, 'video/') && $this->wantsVideo($kind, $variant)) {
                $this->attachOne($block, $this->placeholderVideo());
                $videoAttached = true;
            }

            if (str_starts_with($mediaType, 'audio/')) {
                $this->attachOne($block, $this->placeholderAudio());

                break;
            }

            if ('application/pdf' === $mediaType) {
                $document = $this->placeholderDocument();
                if (null !== $document) {
                    $block->addMedia($document);
                }

                break;
            }
        }
    }

    // "image_compare" is a fixed before/after pair rather than going through the generic media_multi_upload count below
    private function imageCount(string $kind, string $variant): int
    {
        if ('slider' === $kind && 'freeflow' === $variant) {
            return 5;
        }

        // A fixed pair each - before/after, recto/verso - so neither offers the bulk upload the generic count below reads
        if ('image_compare' === $kind || 'flip_card' === $kind) {
            return 2;
        }

        // The video covers the whole section, so the only image that ever shows is the still painted under it
        if ('hero' === $kind && 'video' === $variant) {
            return 1;
        }

        if ('article' === $kind) {
            return 3;
        }

        return $this->registry->allowsMultiUpload($kind) ? 2 : 1;
    }

    // Empty when the app declares no placeholder image, rather than three cards each showing a broken one
    /**
     * @return Media[]
     */
    private function placeholderPortfolioProjects(bool $linked = true): array
    {
        // Generic client-project copy, not tied to any real portfolio
        $projects = [
            ['Refonte e-commerce', 'Une boutique en ligne repensée pour la conversion, développée sur mesure avec Symfony.'],
            ['Application SaaS', 'Une plateforme métier sur mesure, de la conception à la mise en production.'],
            ['Site vitrine', 'Un site rapide, accessible et facile à maintenir, sans usine à gaz.'],
        ];

        $medias = [];
        foreach ($projects as $project) {
            $image = $this->nextPlaceholderImage();
            if (null === $image) {
                break;
            }

            $image
                ->setAlt($project[0])
                ->setLabel($project[0])
                ->setDescription($project[1]);

            // The zoom only fires on a project carrying no url (see components/Portfolio/Grid.html.twig), so a variant demonstrating it gets its cards linkless
            if ($linked) {
                $image->setUrl('#');
            }

            $medias[] = $image;
        }

        return $medias;
    }

    // Public for GalleryShowcaseProviderInterface previews, null when the app declares no image
    public function nextPlaceholderImage(): ?Media
    {
        $images = $this->placeholderMedia?->getImages() ?? [];
        if ([] === $images) {
            return null;
        }

        $filename = $images[$this->photoCursor % count($images)];
        ++$this->photoCursor;

        // Sets mimeType so templates like Video.html.twig can find the cover image among fixtures
        return $this->placeholder($filename, 'image/webp', 'Photo d\'exemple');
    }

    // Images the site keyed under one name, in order, empty when none so each caller chooses its fallback
    /** @return list<Media> */
    public function placeholderImagesFor(string $key, string $alt): array
    {
        $medias = [];
        foreach ($this->placeholderMedia?->getImagesFor($key) ?? [] as $filename) {
            $media = $this->placeholder($filename, 'image/webp', $alt);
            if (null !== $media) {
                $medias[] = $media;
            }
        }

        return $medias;
    }

    private function placeholderVideo(): ?Media
    {
        return $this->placeholder($this->placeholderMedia?->getVideo(), 'video/mp4', 'Vidéo d\'exemple');
    }

    private function placeholderAudio(): ?Media
    {
        return $this->placeholder($this->placeholderMedia?->getAudio(), 'audio/mpeg', 'Audio d\'exemple');
    }

    private function placeholderDocument(): ?Media
    {
        return $this->placeholder($this->placeholderMedia?->getDocument(), 'application/pdf', 'Document d\'exemple');
    }

    // $default mimetype unless the extension is known, so a wrong type never misfiles a .webm or .ogg
    private function placeholder(?string $filename, string $default, string $alt): ?Media
    {
        if (null === $filename || '' === $filename) {
            return null;
        }

        // Reads mimetype within the slot's family, as .ogg and .webm can be audio or video
        $extensions = [
            'image/' => ['webp' => 'image/webp', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif', 'svg' => 'image/svg+xml'],
            'video/' => ['mp4' => 'video/mp4', 'webm' => 'video/webm', 'ogv' => 'video/ogg', 'ogg' => 'video/ogg', 'mov' => 'video/quicktime'],
            'audio/' => ['mp3' => 'audio/mpeg', 'ogg' => 'audio/ogg', 'oga' => 'audio/ogg', 'webm' => 'audio/webm', 'wav' => 'audio/wav', 'm4a' => 'audio/mp4'],
            'application/' => ['pdf' => 'application/pdf'],
        ];
        $family = strstr($default, '/', true) . '/';
        $extension = strtolower(pathinfo($filename, \PATHINFO_EXTENSION));

        return new Media()
            ->setFilename($filename)
            ->setMimeType($extensions[$family][$extension] ?? $default)
            ->setAlt($alt);
    }
}
