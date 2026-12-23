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
use Dompdf\Helpers;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

// The site's logo where the footer of a PDF carries {logo}, read from the fixed name the library gives it at the root of public/
#[Exclude]
final readonly class PdfFooterLogo
{
    public const string MARKER = '{logo}';

    // The logo's height for a text of size 1, a little above its capitals
    public const float HEIGHT = 1.4;

    // The part of its height the logo goes below the baseline, a margin box standing it there, so that it is centred on the capitals
    private const float DROP = 0.25;

    // The formats every engine draws, the vector one first
    private const array EXTENSIONS = ['svg', 'webp', 'png', 'jpg', 'jpeg'];

    // The width a vector logo is turned into pixels at, for the callers drawing none
    private const int PIXELS = 256;

    private function __construct(
        public string $path,
        // The width for a height of 1
        public float $ratio,
    ) {
    }

    // The logo of the site, null when it has none or one whose size cannot be read
    public static function find(string $projectDir): ?self
    {
        foreach (self::EXTENSIONS as $extension) {
            $path = $projectDir . '/public/' . Media::ROLE_LOGO . '.' . $extension;
            if (is_file($path)) {
                [$width, $height] = Helpers::dompdf_getimagesize($path);

                return $width > 0 && $height > 0 ? new self($path, $width / $height) : null;
            }
        }

        return null;
    }

    // The text before the logo and the one after it, a second marker removed rather than printed, null when the footer has none to draw
    /** @return array{string, string}|null */
    public static function split(string $footer): ?array
    {
        $parts = explode(self::MARKER, $footer, 2);

        return isset($parts[1]) ? [$parts[0], self::strip($parts[1])] : null;
    }

    // The footer of a site without a logo, no blank left where it would stand
    public static function strip(string $footer): string
    {
        return str_replace([self::MARKER . ' ', self::MARKER], '', $footer);
    }

    // The logo as an image of CSS pixels and points, the height given in points, a margin box having no other way to size a picture
    public function dataUri(float $height): string
    {
        $width = $height * $this->ratio;
        $type = match (pathinfo($this->path, \PATHINFO_EXTENSION)) {
            'svg' => 'svg+xml',
            'jpg' => 'jpeg',
            default => pathinfo($this->path, \PATHINFO_EXTENSION),
        };
        $image = sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="%1$Fpt" height="%2$Fpt" viewBox="0 0 %1$F %2$F" overflow="visible"><image y="%5$F" width="%1$F" height="%2$F" xlink:href="data:image/%3$s;base64,%4$s"/></svg>',
            $width,
            $height,
            $type,
            base64_encode((string) file_get_contents($this->path)),
            $height * self::DROP
        );

        return 'data:image/svg+xml;base64,' . base64_encode($image);
    }

    // The logo in pixels, transparency kept, for a PDF written without an engine; null when the server cannot decode it
    public function pixels(): ?\GdImage
    {
        $content = str_ends_with($this->path, '.svg')
            ? new SvgRasterizer()->rasterize($this->path, self::PIXELS)
            : (string) file_get_contents($this->path);

        return null === $content ? null : (@imagecreatefromstring($content) ?: null);
    }
}
