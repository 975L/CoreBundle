<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Service;

// SVG to PNG for GD pipelines; without ext-imagick nothing is handled and SVGs are refused at validation
class SvgRasterizer
{
    // Renders far above target size and lets the icon pipeline downscale, smoother than direct rasterizing
    public const int RENDER_SIZE = 512;

    // The density one SVG user unit is one pixel at - the rendering density is scaled from it so the output lands on RENDER_SIZE whatever size the document declares
    private const int BASE_DENSITY = 96;

    // Assumed for a document declaring neither a width nor a viewBox: small enough that the rendering density stays generous, the final thumbnail capping the result at RENDER_SIZE anyway
    private const int DEFAULT_WIDTH = 100;

    // ImageMagick reads SVG through librsvg when that delegate is installed, and through its own (far more limited) internal renderer otherwise - either way the extension has to expose the format at all
    public static function isSupported(): bool
    {
        return extension_loaded('imagick') && [] !== \Imagick::queryFormats('SVG');
    }

    // Replaces an SVG by its PNG rendering, keeping transparency, false and untouched otherwise
    public function rasterizeInPlace(string $absolutePath, int $size = self::RENDER_SIZE): bool
    {
        $rendered = $this->rasterize($absolutePath, $size);

        return null !== $rendered && false !== file_put_contents($absolutePath, $rendered);
    }

    // Validates rendering before upload, else SVG would be stored under .ico/.png; the second render is deliberate
    public function canRasterize(string $absolutePath): bool
    {
        return null !== $this->rasterize($absolutePath);
    }

    // The PNG rendering of an SVG, $size pixels wide, null for anything that is not an SVG this can turn into pixels - callers hand it any file and keep their own handling for the rest
    public function rasterize(string $absolutePath, int $size = self::RENDER_SIZE): ?string
    {
        // Bytes read to find the root tag past xml declaration, doctype and comments
        $head = (string) file_get_contents($absolutePath, false, null, 0, 8192);

        if (!self::isSupported() || !preg_match('/<svg\b[^>]*>/i', $head, $rootTag)) {
            return null;
        }

        try {
            return $this->render($absolutePath, $this->declaredWidth($rootTag[0]), $size);
        } catch (\Throwable) {
            // A malformed or unsupported SVG (ImageMagick's internal renderer chokes on a good deal of real-world markup) must not take the whole upload down
            return null;
        }
    }

    // Sets density to render at RENDER_SIZE, as scaling a default rendering blurs
    private function render(string $absolutePath, ?float $declaredWidth, int $size): string
    {
        $width = $declaredWidth ?? self::DEFAULT_WIDTH;
        $density = (int) ceil(self::BASE_DENSITY * $size / $width);

        $imagick = new \Imagick();
        $imagick->setBackgroundColor(new \ImagickPixel('transparent'));
        $imagick->setResolution($density, $density);

        // ImageMagick flatly refuses to read an SVG declaring neither a size nor a viewBox ("must specify image size"), so it is handed the very width the density was just computed from
        if (null === $declaredWidth) {
            $imagick->setSize((int) $width, (int) $width);
        }

        $imagick->readImage($absolutePath);

        // png32 to keep the alpha channel needed by icon padding and the .ico wrapper
        $imagick->setImageFormat('png32');
        $imagick->thumbnailImage($size, 0);
        $blob = $imagick->getImageBlob();
        $imagick->clear();

        return $blob;
    }

    // Reads size from the root tag only, excluding stroke-width and percentages, else viewBox, else null
    private function declaredWidth(string $rootTag): ?float
    {
        if (preg_match('/(?<![-\w])width\s*=\s*["\']([\d.]+)(?:px)?["\']/', $rootTag, $matches) && $matches[1] > 0) {
            return (float) $matches[1];
        }

        if (preg_match('/\bviewBox\s*=\s*["\'][\d.\-]+[\s,]+[\d.\-]+[\s,]+([\d.]+)/', $rootTag, $matches) && $matches[1] > 0) {
            return (float) $matches[1];
        }

        return null;
    }
}
