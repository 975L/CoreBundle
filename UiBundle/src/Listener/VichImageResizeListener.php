<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Listener;

use c975L\UiBundle\Contract\VichImageResizableInterface;
use c975L\UiBundle\Contract\VichMultiSizeImageInterface;
use c975L\UiBundle\Contract\VichOriginalKeepableInterface;
use c975L\UiBundle\Contract\VichWatermarkableInterface;
use c975L\UiBundle\Entity\Media;
use c975L\UiBundle\Model\Watermark;
use c975L\UiBundle\Service\ImageDimensionsReader;
use c975L\UiBundle\Service\ImageWatermarker;
use c975L\UiBundle\Service\SvgRasterizer;
use c975L\UiBundle\Storage\PrivateDirectory;
use Imagine\Gd\Imagine;
use Imagine\Image\Box;
use Imagine\Image\ImageInterface;
use Imagine\Image\Palette\Color\ColorInterface;
use Imagine\Image\Palette\RGB;
use Imagine\Image\Point;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\File;
use Vich\UploaderBundle\Event\Event;

#[AsEventListener(event: 'vich_uploader.post_upload', method: 'onPostUpload')]
class VichImageResizeListener
{
    // Image types GD can read, judged by content; .ico is excluded, else a site_graphic reimport would crash the import
    private const array READABLE_IMAGE_TYPES = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP];

    // Allow-list of original extensions by real mime type, as the stored one is webp and the client name is untrusted
    private const array ORIGINAL_EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
        'image/tiff' => 'tif',
    ];

    private readonly Filesystem $filesystem;

    public function __construct(
        private readonly ParameterBagInterface $parameterBag,
        private readonly ImageDimensionsReader $imageDimensionsReader,
        private readonly SvgRasterizer $svgRasterizer,
        private readonly ImageWatermarker $imageWatermarker,
    ) {
        $this->filesystem = new Filesystem();
    }

    public function onPostUpload(Event $event): void
    {
        $entity = $event->getObject();
        $mapping = $event->getMapping();
        $filename = $mapping->getFileName($entity);
        $absolutePath = $this->parameterBag->get('kernel.project_dir') . '/public/' . $filename;

        if (!$this->filesystem->exists($absolutePath)) {
            return;
        }

        // Resets the time limit per upload, work being bounded per file but not per batch
        $this->renewTimeLimit();

        // Fires per Vich field, so file bytes decide, else a video beside an image would go to the resizer
        $isImage = $this->isImage($absolutePath);

        // Before processImage() or rasterizeInPlace() overwrite it, the only moment the original upload exists
        if ($isImage && $entity instanceof VichOriginalKeepableInterface) {
            $this->keepOriginal($entity, $filename, $absolutePath);
        }

        if ($isImage && $entity instanceof VichImageResizableInterface) {
            $spec = $entity instanceof Media ? $entity->getFixedIconSpec() : null;

            // Rasterizes SVG icons and og-image in place first, detected by content, the og-image at its own width
            if ($entity instanceof Media && $entity->rasterizesSvg()) {
                $this->svgRasterizer->rasterizeInPlace($absolutePath, null !== $spec ? SvgRasterizer::RENDER_SIZE : $entity->getImageWidth());
            }

            // Files GD can't decode (odd svg, reimported .ico) are kept as uploaded, only dimensions recorded
            if ($this->isReadable($absolutePath)) {
                if (null !== $spec) {
                    $this->processFixedIcon($entity, $absolutePath, $spec);
                } else {
                    $this->processImage($entity, $absolutePath);
                }
            }

            $this->storeDimensions($entity, $absolutePath);

            return;
        }

        // A paid download, or a document reserved to members, leaves public/ before anyone can fetch it from there
        $privateDirectory = PrivateDirectory::resolve($entity);
        if (null !== $privateDirectory) {
            $this->moveFileToPrivate($privateDirectory, $filename, $absolutePath);
        }
    }

    // Reprocesses a stored file as an upload would today, true if rewritten; icons skipped, watermarked ones never resized
    public function optimizeStoredImage(VichImageResizableInterface $entity, string $absolutePath, bool $write = true): bool
    {
        if (($entity instanceof Media && null !== $entity->getFixedIconSpec()) || !$this->isReadable($absolutePath)) {
            return false;
        }

        $size = (array) getimagesize($absolutePath);
        $isWebp = IMAGETYPE_WEBP === $size[2];
        if ($isWebp && $size[0] <= $entity->getImageWidth()) {
            return false;
        }

        $convertOnly = $entity instanceof VichWatermarkableInterface;
        if (($convertOnly && $isWebp) || !$write) {
            return !($convertOnly && $isWebp);
        }

        if ($convertOnly) {
            new Imagine()->open($absolutePath)->save($absolutePath, ['format' => 'webp', 'webp_quality' => 90]);
        } else {
            $this->processImage($entity, $absolutePath, false);
        }

        $this->storeDimensions($entity, $absolutePath);

        return true;
    }

    // Restarts the current time limit per file; function_exists() as hosts may disable it, and a 0 limit is left alone
    private function renewTimeLimit(): void
    {
        if (!\function_exists('set_time_limit')) {
            return;
        }

        $limit = (int) \ini_get('max_execution_time');
        if ($limit > 0) {
            set_time_limit($limit);
        }
    }

    // Image type from magic bytes, errors suppressed; also covers SVG and .ico, broader than isReadable()
    private function isImage(string $absolutePath): bool
    {
        $mimeType = new File($absolutePath)->getMimeType();

        return null !== $mimeType && str_starts_with($mimeType, 'image/');
    }

    private function isReadable(string $absolutePath): bool
    {
        $size = @getimagesize($absolutePath);

        return false !== $size && in_array($size[2], self::READABLE_IMAGE_TYPES, true);
    }

    // "$withDerivatives" off for a stored file being brought back in line: its siblings were cut from an upload that is gone, and cutting them again from the stored file would only lower their resolution
    private function processImage(VichImageResizableInterface $entity, string $absolutePath, bool $withDerivatives = true): void
    {
        $imagine = new Imagine();
        $media = $imagine->open($absolutePath);

        // Before any size is measured off it: a photo shot upright comes out of GD lying on its side, and every width/height below would then describe the wrong one of its two dimensions
        $this->autoOrient($media, $absolutePath);

        // Resolved once from the untouched original and reused for each derivative below, so a photo's thumbnail never ends up carrying the other signature than its highres (see ImageWatermarker::prepare)
        $watermark = $entity instanceof VichWatermarkableInterface
            ? $this->imageWatermarker->prepare($entity, $media)
            : null;

        // Derivatives first, the largest reused for the stored file, avoiding repeated resampling that timed out batches
        $carriesWatermark = false;
        if ($withDerivatives && $entity instanceof VichMultiSizeImageInterface) {
            $media = $this->processMultiSizeDerivatives($entity, $media, $absolutePath, $watermark);
            $carriesWatermark = true;
        }

        // Never upscales past the source, and caps "medium" to "highres" so the two resolutions never invert
        $size = $media->getSize();
        $width = min($entity->getImageWidth(), $size->getWidth());
        $height = (int) ($size->getHeight() * $width / $size->getWidth());

        $media->resize(new Box($width, $height));

        // Only an entity with no derivatives of its own is stamped here: a multi-size one was cut from a highres already signed, and laying a second logo on it would double the first
        if (null !== $watermark && !$carriesWatermark) {
            $this->imageWatermarker->stamp($media, $watermark);
        }

        $media->save($absolutePath, [
            'format' => 'webp',
            'webp_quality' => 90,
        ]);

        if (method_exists($entity, 'setSize')) {
            $entity->setSize(new \SplFileInfo($absolutePath)->getSize());
        }
    }

    // Applies EXIF orientation once, as GD ignores it and webp keeps no EXIF; the kept original is untouched
    private function autoOrient(ImageInterface $image, string $absolutePath): void
    {
        // ext-exif is a suggestion, not a requirement - and only jpeg/tiff carry the tag at all, the suppression covering every format that has no EXIF segment to read
        if (!\function_exists('exif_read_data')) {
            return;
        }

        $exif = @exif_read_data($absolutePath);
        $orientation = \is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;

        // The eight EXIF orientations as ImageMagick's "-auto-orient" resolves them, rotations clockwise
        match ($orientation) {
            2 => $image->flipHorizontally(),
            3 => $image->rotate(180),
            4 => $image->flipVertically(),
            5 => $image->flipVertically()->rotate(90),
            6 => $image->rotate(90),
            7 => $image->flipHorizontally()->rotate(90),
            8 => $image->rotate(270),
            default => $image,
        };
    }

    // Stores the served file's size after resizing, overwriting old values; method_exists as other entities lack the columns
    private function storeDimensions(object $entity, string $absolutePath): void
    {
        if (!method_exists($entity, 'setWidth') || !method_exists($entity, 'setHeight')) {
            return;
        }

        $dimensions = $this->imageDimensionsReader->read($absolutePath);
        if (null === $dimensions) {
            return;
        }

        $entity->setWidth((string) $dimensions['width']);
        $entity->setHeight((string) $dimensions['height']);
    }

    // Thumbnail and highres siblings from a copy, named as VichMultiSizeImageInterface consumers expect; thumbnail uncropped
    private function processMultiSizeDerivatives(VichMultiSizeImageInterface $entity, ImageInterface $original, string $absolutePath, ?Watermark $watermark): ImageInterface
    {
        $base = preg_replace('/\.[^.]+$/', '', $absolutePath);
        $originalSize = $original->getSize();

        $highresWidth = min($entity->getHighresWidth(), $originalSize->getWidth());
        $highresHeight = (int) ($originalSize->getHeight() * $highresWidth / $originalSize->getWidth());

        // Resized in place, as copying a 24-megapixel image costs a full allocation
        $highres = $original->resize(new Box($highresWidth, $highresHeight));

        // Watermarks once before resizing, so every size carries the same signature in proportion
        if (null !== $watermark) {
            $this->imageWatermarker->stamp($highres, $watermark);
        }

        $highres->save($base . '-highres.webp', ['format' => 'webp', 'webp_quality' => 90]);

        // An entity no screen shows as a grid asks for no thumbnail at all (see VichMultiSizeImageInterface::getThumbnailSize)
        $thumbnailSize = $entity->getThumbnailSize();
        if ($thumbnailSize > 0) {
            $highres->copy()
                ->thumbnail(new Box($thumbnailSize, $thumbnailSize), ImageInterface::THUMBNAIL_INSET)
                ->save($base . '-thumb.webp', ['format' => 'webp', 'webp_quality' => 90]);
        }

        return $highres;
    }

    // Fits the upload inside the role's exact square without cropping, then converts, .ico being hand-wrapped
    private function processFixedIcon(VichImageResizableInterface $entity, string $absolutePath, array $spec): void
    {
        $imagine = new Imagine();
        $thumbnail = $imagine->open($absolutePath)->thumbnail(
            new Box($spec['width'], $spec['height']),
            ImageInterface::THUMBNAIL_INSET
        );

        // The png is an apple-touch-icon, whose transparency iOS paints black: a wordmark would sit between two black bands on the home screen, so its padding is opaque white
        $icon = $imagine->create(new Box($spec['width'], $spec['height']), new RGB()->color('#ffffff', 'ico' === $spec['format'] ? 0 : 100));
        $thumbnailSize = $thumbnail->getSize();
        $icon->paste($thumbnail, new Point(
            (int) (($spec['width'] - $thumbnailSize->getWidth()) / 2),
            (int) (($spec['height'] - $thumbnailSize->getHeight()) / 2)
        ));

        if ('ico' === $spec['format']) {
            file_put_contents($absolutePath, $this->wrapAsIco($icon, $spec['width'], $spec['height']));
        } else {
            $icon->save($absolutePath, ['format' => $spec['format']]);
        }

        if (method_exists($entity, 'setSize')) {
            $entity->setSize(new \SplFileInfo($absolutePath)->getSize());
        }
    }

    // Uncompressed bitmap in ICO, since gdk-pixbuf rejects PNG-compressed entries and breaks Nemo/Nautilus thumbnails
    private function wrapAsIco(ImageInterface $image, int $width, int $height): string
    {
        $dib = $this->buildIcoDib($image, $width, $height);
        $header = pack('vvv', 0, 1, 1);
        $entry = pack('CCCCvvVV', $width, $height, 0, 0, 1, 32, strlen($dib), 6 + 16);

        return $header . $entry . $dib;
    }

    // Builds the BITMAPINFOHEADER + pixel data (BGRA, bottom-up) + AND mask expected inside an ICO entry
    private function buildIcoDib(ImageInterface $image, int $width, int $height): string
    {
        $pixels = '';

        for ($y = $height - 1; $y >= 0; --$y) {
            for ($x = 0; $x < $width; ++$x) {
                // Read by component rather than through the RGB class' own getters: those are not on the interface getColorAt() answers, and the ICO payload only ever needs these three values
                $color = $image->getColorAt(new Point($x, $y));
                $alpha = (int) round($color->getAlpha() * 255 / 100);
                $pixels .= pack(
                    'C4',
                    $color->getValue(ColorInterface::COLOR_BLUE),
                    $color->getValue(ColorInterface::COLOR_GREEN),
                    $color->getValue(ColorInterface::COLOR_RED),
                    $alpha
                );
            }
        }

        // 1 bit per pixel, rows padded to a 4-byte boundary - unused since alpha carries transparency
        $andMask = str_repeat("\0", (int) (4 * ceil($width / 32)) * $height);

        $dibHeader = pack(
            'VVVvvVVVVVV',
            40,
            $width,
            $height * 2,
            1,
            32,
            0,
            strlen($pixels) + strlen($andMask),
            0,
            0,
            0,
            0
        );

        return $dibHeader . $pixels . $andMask;
    }

    // Copied, not moved: the derivatives generated below are what the site serves, the original only being kept so it can be re-processed later without a re-upload
    private function keepOriginal(VichOriginalKeepableInterface $entity, string $filename, string $publicPath): void
    {
        $directory = $entity->getOriginalDirectory();
        if (null === $directory) {
            return;
        }

        // A type not on the list is not kept at all rather than copied under a guessed extension - an upload whose original cannot be named safely is one this has no business writing anywhere
        $extension = self::ORIGINAL_EXTENSIONS[(string) new File($publicPath)->getMimeType()] ?? null;
        if (null === $extension) {
            return;
        }

        // Same base name as the stored file so a media's four files read as one set, only the extension differs
        $originalFilename = preg_replace('/\.[^.\/]+$/', '-original.' . $extension, $filename);
        $originalPath = $this->parameterBag->get('kernel.project_dir') . '/' . $directory . '/' . $originalFilename;

        $this->filesystem->mkdir(\dirname($originalPath), 0755);
        $this->filesystem->copy($publicPath, $originalPath, true);

        $entity->setOriginalFilename($originalFilename);
    }

    private function moveFileToPrivate(string $privateDirectory, string $filename, string $publicPath): void
    {
        $privatePath = $this->parameterBag->get('kernel.project_dir') . '/' . $privateDirectory . '/' . $filename;

        $this->filesystem->mkdir(dirname($privatePath), 0755);
        $this->filesystem->copy($publicPath, $privatePath, true);
        $this->filesystem->remove($publicPath);
    }
}
