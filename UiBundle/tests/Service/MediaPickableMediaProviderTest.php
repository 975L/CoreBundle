<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Service;

use c975L\UiBundle\Entity\Media;
use c975L\UiBundle\Repository\MediaRepository;
use c975L\UiBundle\Service\MediaPickableMediaProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Translation\TranslatableMessage;
use Vich\UploaderBundle\Templating\Helper\UploaderHelperInterface;

class MediaPickableMediaProviderTest extends TestCase
{
    private function createProvider(?string $asset, Media ...$medias): MediaPickableMediaProvider
    {
        $repository = $this->createStub(MediaRepository::class);
        $repository->method('findPickable')->willReturn($medias);
        $uploaderHelper = $this->createStub(UploaderHelperInterface::class);
        $uploaderHelper->method('asset')->willReturn($asset);

        return new MediaPickableMediaProvider($repository, $uploaderHelper);
    }

    // The file as the web server serves it, without its leading slash, a picture its own thumbnail
    public function testAPictureIsOfferedByItsWebPath(): void
    {
        $media = new Media()->setFilename('item-1.webp')->setMimeType('image/webp')->setAlt('Item 1');

        $pickable = $this->createProvider('/medias/item-1.webp', $media)->findPickableMedia('', 10)[0];

        $this->assertSame('medias/item-1.webp', $pickable->path);
        $this->assertSame('Item 1', $pickable->title);
        $this->assertSame('image/webp', $pickable->mimeType);
        $this->assertSame('medias/item-1.webp', $pickable->thumbnailPath);
        $this->assertNull($pickable->sourceType);
    }

    // A video has no picture to show as its thumbnail
    public function testAVideoHasNoThumbnail(): void
    {
        $media = new Media()->setFilename('item-1.mp4')->setMimeType('video/mp4');

        $pickable = $this->createProvider('/medias/item-1.mp4', $media)->findPickableMedia('', 10)[0];

        $this->assertNull($pickable->thumbnailPath);
        $this->assertSame('item-1.mp4', $pickable->title);
    }

    // The caption names it when no alt text does
    public function testTheCaptionTitlesAMediaWithoutAltText(): void
    {
        $media = new Media()->setFilename('item-1.webp')->setMimeType('image/webp')->setLabel('Catalog');

        $this->assertSame('Catalog', $this->createProvider('/medias/item-1.webp', $media)->findPickableMedia('', 10)[0]->title);
    }

    // A file the uploader cannot place is not offered
    public function testAMediaWithoutWebPathIsLeftOut(): void
    {
        $media = new Media()->setFilename('item-1.webp')->setMimeType('image/webp');

        $this->assertSame([], $this->createProvider(null, $media)->findPickableMedia('', 10));
    }

    public function testTheLabelIsTheMediaLibrary(): void
    {
        $label = $this->createProvider(null)->getPickableMediaLabel();

        $this->assertInstanceOf(TranslatableMessage::class, $label);
        $this->assertSame('label.media_library', $label->getMessage());
    }
}
