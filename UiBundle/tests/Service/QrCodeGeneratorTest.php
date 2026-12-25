<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Service;

use c975L\UiBundle\Model\QrCodeOptions;
use c975L\UiBundle\Service\QrCodeGenerator;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Adapter\TagAwareAdapter;
use Symfony\Component\HttpFoundation\Request;

class QrCodeGeneratorTest extends TestCase
{
    public function testItDrawsAPngByDefault(): void
    {
        $image = new QrCodeGenerator(new TagAwareAdapter(new ArrayAdapter()))->generate('https://example.com/page');

        $this->assertSame('image/png', $image->mimeType);
        $this->assertStringStartsWith("\x89PNG", $image->content);
        $this->assertStringStartsWith('data:image/png;base64,', $image->getDataUri());
    }

    public function testItDrawsAnSvgWhenAsked(): void
    {
        $image = new QrCodeGenerator(new TagAwareAdapter(new ArrayAdapter()))->generate('https://example.com/page', new QrCodeOptions(format: QrCodeOptions::FORMAT_SVG));

        $this->assertSame('image/svg+xml', $image->mimeType);
        $this->assertStringContainsString('<svg', $image->content);
        $this->assertStringNotContainsString('<text', $image->content);
    }

    // The SVG writer ignores labels: the text is added below the code, which grows taller to hold it, as a PNG does
    public function testAnSvgCarriesItsLabelBelowTheCode(): void
    {
        $generator = new QrCodeGenerator(new TagAwareAdapter(new ArrayAdapter()));
        $plain = new \SimpleXMLElement($generator->generate('https://example.com/page', new QrCodeOptions(format: QrCodeOptions::FORMAT_SVG))->content);
        $labelled = new \SimpleXMLElement($generator->generate('https://example.com/page', new QrCodeOptions(format: QrCodeOptions::FORMAT_SVG, color: '123456', label: 'example.com/<page>'))->content);

        $this->assertSame('example.com/<page>', (string) $labelled->text);
        $this->assertSame('#123456', (string) $labelled->text['fill']);
        $this->assertSame((string) $plain['width'], (string) $labelled['width']);
        $this->assertGreaterThan((float) $plain['height'], (float) $labelled['height']);
    }

    // The tail of a "q" is drawn whole under a large label: the last line of the picture stays blank
    public function testTheTailOfTheLettersOfALabelIsNotCut(): void
    {
        $generator = new QrCodeGenerator(new TagAwareAdapter(new ArrayAdapter()));
        $picture = imagecreatefromstring($generator->generate('https://example.com/page', new QrCodeOptions(size: 792, label: 'example.com/gq', labelFontSize: 60))->content);

        $this->assertInstanceOf(\GdImage::class, $picture);
        $bottom = imagesy($picture) - 1;
        for ($x = 0; $x < imagesx($picture); ++$x) {
            $this->assertGreaterThan(200, imagecolorsforindex($picture, (int) imagecolorat($picture, $x, $bottom))['red']);
        }
    }

    // The same room is left in an SVG, whose label is laid out by the service itself
    public function testAnSvgLeavesRoomUnderALargeLabel(): void
    {
        $generator = new QrCodeGenerator(new TagAwareAdapter(new ArrayAdapter()));
        $room = [];
        foreach ([16, 60] as $fontSize) {
            $svg = new \SimpleXMLElement($generator->generate('https://example.com/page', new QrCodeOptions(format: QrCodeOptions::FORMAT_SVG, label: 'example.com/gq', labelFontSize: $fontSize))->content);
            $room[$fontSize] = (float) explode(' ', (string) $svg['viewBox'])[3] - (float) $svg->text['y'];
        }

        $this->assertGreaterThanOrEqual(10, $room[16]);
        $this->assertGreaterThan($room[16], $room[60]);
    }

    // The whole point of the service: a code asked for again is read back, not drawn a second time
    public function testASecondCallIsReadFromTheCache(): void
    {
        $cache = new TagAwareAdapter(new ArrayAdapter());
        $generator = new QrCodeGenerator($cache);
        $first = $generator->generate('https://example.com/page');

        $this->assertTrue($cache->hasItem('ui_qrcode_' . hash('xxh128', serialize(['https://example.com/page', new QrCodeOptions()]))));
        $this->assertSame($first->content, $generator->generate('https://example.com/page')->content);
    }

    // A code drawn with options a visitor picks freely leaves nothing behind
    public function testAnUncachedCodeIsDrawnWithoutAnEntry(): void
    {
        $cache = new TagAwareAdapter(new ArrayAdapter());
        $image = new QrCodeGenerator($cache)->generate('https://example.com/page', cached: false);

        $this->assertStringStartsWith("\x89PNG", $image->content);
        $this->assertFalse($cache->hasItem('ui_qrcode_' . hash('xxh128', serialize(['https://example.com/page', new QrCodeOptions()]))));
    }

    // Two drawings of the same data are two entries, or a label-less code would be served where a labelled one was asked for
    public function testOptionsArePartOfTheKey(): void
    {
        $generator = new QrCodeGenerator(new TagAwareAdapter(new ArrayAdapter()));

        $this->assertNotSame(
            $generator->generate('https://example.com/page')->content,
            $generator->generate('https://example.com/page', new QrCodeOptions(size: 400))->content,
        );
    }

    // What lets a shortcut or a page drop its codes when the url they encode changes
    public function testInvalidatingAnOwnerTagDropsItsCodes(): void
    {
        $cache = new TagAwareAdapter(new ArrayAdapter());
        $generator = new QrCodeGenerator($cache);
        $generator->generate('https://example.com/a', tags: ['owner_a']);
        $generator->generate('https://example.com/b', tags: ['owner_b']);

        $cache->invalidateTags(['owner_a']);

        $this->assertFalse($cache->hasItem('ui_qrcode_' . hash('xxh128', serialize(['https://example.com/a', new QrCodeOptions()]))));
        $this->assertTrue($cache->hasItem('ui_qrcode_' . hash('xxh128', serialize(['https://example.com/b', new QrCodeOptions()]))));
    }

    public function testTheResponseAnswersNotModifiedToAMatchingEtag(): void
    {
        $generator = new QrCodeGenerator(new TagAwareAdapter(new ArrayAdapter()));
        $image = $generator->generate('https://example.com/page');
        $etag = $generator->response($image, new Request())->getEtag();

        $request = new Request();
        $request->headers->set('If-None-Match', (string) $etag);
        $response = $generator->response($image, $request, true);

        $this->assertSame(304, $response->getStatusCode());
        $this->assertTrue($response->headers->hasCacheControlDirective('public'));
    }
}
