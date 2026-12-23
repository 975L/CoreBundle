<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Service;

use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\UiBundle\Service\DompdfGenerator;
use c975L\UiBundle\Service\PdfFooterLogo;
use c975L\UiBundle\Service\SvgRasterizer;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\Attribute\Exclude;
use Symfony\Component\Filesystem\Filesystem;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

// The logo standing where the footer of a PDF carries {logo}, or nothing on a site without one
class PdfFooterLogoTest extends TestCase
{
    private string $projectDir;

    // An empty site of its own for each test
    protected function setUp(): void
    {
        $this->projectDir = sys_get_temp_dir() . uniqid('/footer-logo-');
        mkdir($this->projectDir . '/public', 0o755, true);
    }

    // The site removed, logo included
    protected function tearDown(): void
    {
        new Filesystem()->remove($this->projectDir);
    }

    // No logo file, no logo, and the marker leaves no blank behind
    public function testASiteWithoutALogoHasNone(): void
    {
        $this->assertNull(PdfFooterLogo::find($this->projectDir));
        $this->assertSame('by Catalog', PdfFooterLogo::strip('by {logo} Catalog'));
    }

    // A file that is no image is as good as none, the footer keeping its text
    public function testALogoThatCannotBeReadIsNone(): void
    {
        file_put_contents($this->projectDir . '/public/logo.png', 'not an image');

        $this->assertNull(PdfFooterLogo::find($this->projectDir));
    }

    // One logo drawn, a second marker removed rather than printed
    public function testTheFooterIsSplitAroundTheLogo(): void
    {
        $this->assertSame(['by ', ' Catalog'], PdfFooterLogo::split('by {logo} Catalog'));
        $this->assertSame(['by ', ' Catalog'], PdfFooterLogo::split('by {logo} {logo} Catalog'));
        $this->assertNull(PdfFooterLogo::split('by Catalog'));
    }

    // Twice as wide as high, whatever the size it was drawn at
    public function testARasterLogoKeepsItsProportions(): void
    {
        $this->writePng();
        $logo = PdfFooterLogo::find($this->projectDir);

        $this->assertInstanceOf(PdfFooterLogo::class, $logo);
        $this->assertEqualsWithDelta(2.0, $logo->ratio, 0.001);
        $this->assertSame(40, imagesx($logo->pixels()));
        $svg = base64_decode(substr($logo->dataUri(10), \strlen('data:image/svg+xml;base64,')));
        $this->assertStringContainsString('<image y="2.500000"', $svg);
        $this->assertStringContainsString('width="20.000000pt" height="10.000000pt"', $svg);
        $this->assertStringContainsString('data:image/png;base64,', $svg);
    }

    // An SVG keeps its proportions, rasterized at a fixed width
    public function testAVectorLogoIsTurnedIntoPixels(): void
    {
        if (!SvgRasterizer::isSupported()) {
            $this->markTestSkipped('Imagick reads no SVG here.');
        }

        file_put_contents($this->projectDir . '/public/logo.svg', '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 60 30"><rect width="60" height="30" fill="#1F4D3A"/></svg>');
        $logo = PdfFooterLogo::find($this->projectDir);

        $this->assertInstanceOf(PdfFooterLogo::class, $logo);
        $this->assertEqualsWithDelta(2.0, $logo->ratio, 0.001);
        $this->assertSame(256, imagesx($logo->pixels()));
    }

    // Drawn as a picture on every page, the marker never printed
    public function testDompdfDrawsTheLogoInTheFooter(): void
    {
        $this->writePng();
        $generator = new DompdfGenerator(new Environment(new ArrayLoader()), $this->createStub(ConfigServiceInterface::class), $this->projectDir);

        $pdf = $generator->renderHtml('<p>One</p>', ['footer' => 'by {logo} Catalog']);

        $this->assertStringContainsString('/Subtype /Image', $pdf);
        $this->assertStringNotContainsString('/Subtype /Image', $generator->renderHtml('<p>One</p>', ['footer' => 'by Catalog']));
    }

    // Built by find() alone: its private constructor breaks the container of every site once registered as a service
    public function testItIsNoService(): void
    {
        $this->assertNotEmpty(new \ReflectionClass(PdfFooterLogo::class)->getAttributes(Exclude::class));
    }

    // A 40×20 logo, twice as wide as high
    private function writePng(): void
    {
        imagepng(imagecreatetruecolor(40, 20), $this->projectDir . '/public/logo.png');
    }
}
