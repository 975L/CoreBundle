<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Twig;

use c975L\UiBundle\Contract\PageSectionProviderInterface;
use c975L\UiBundle\Model\PageSection;
use c975L\UiBundle\Registry\PageSectionRegistry;
use c975L\UiBundle\Twig\PageSectionRuntime;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Environment;
use Twig\Loader\ArrayLoader;
use Twig\Loader\ChainLoader;
use Twig\Loader\FilesystemLoader;

// What a page holding no keyed list draws of the sections providers add to it
class PageSectionRuntimeTest extends TestCase
{
    // A section printed at the slot it names, with its anchor, name, sentence and its fragment's variables
    public function testASectionIsPrintedAtTheSlotItNames(): void
    {
        $runtime = $this->runtime(new PageSection('extra', 'Extra', 'extra.html.twig', ['word' => 'hello'], after: 'description', anchor: 'more', intro: 'Some more'));
        $subject = new \stdClass();

        $html = $runtime->sections('catalog', $subject, 'description');

        $this->assertStringContainsString('id="more"', $html);
        $this->assertStringContainsString('Extra</h2>', $html);
        $this->assertStringContainsString('Some more', $html);
        $this->assertStringContainsString('[hello]', $html);
        $this->assertSame('', $runtime->sections('catalog', $subject));
    }

    // The closing call prints what comes after nothing and after a slot the page never named, and nothing of a slot already drawn
    public function testTheClosingCallPrintsWhatNoSlotTook(): void
    {
        $runtime = $this->runtime(
            new PageSection('first', 'First', 'extra.html.twig', ['word' => 'a'], after: 'items'),
            new PageSection('second', 'Second', 'extra.html.twig', ['word' => 'b'], after: 'unknown'),
            new PageSection('third', 'Third', 'extra.html.twig', ['word' => 'c']),
        );
        $subject = new \stdClass();

        $this->assertStringContainsString('[a]', $runtime->sections('catalog', $subject, 'items'));
        $closing = $runtime->sections('catalog', $subject);

        $this->assertStringNotContainsString('[a]', $closing);
        $this->assertStringContainsString('[b]', $closing);
        $this->assertStringContainsString('[c]', $closing);
    }

    // A page no provider adds to prints nothing
    public function testAPageNobodyAddsToPrintsNothing(): void
    {
        $this->assertSame('', $this->runtime()->sections('catalog', new \stdClass(), 'items'));
    }

    // The runtime over the bundle's own template and one fragment echoing its variable
    private function runtime(PageSection ...$sections): PageSectionRuntime
    {
        $provider = $this->createStub(PageSectionProviderInterface::class);
        $provider->method('getPageSections')->willReturn($sections);

        $filesystem = new FilesystemLoader();
        $filesystem->addPath(dirname(__DIR__, 2) . '/templates', 'c975LUi');
        $twig = new Environment(new ChainLoader([new ArrayLoader(['extra.html.twig' => '[{{ word }}]']), $filesystem]));

        return new PageSectionRuntime(new PageSectionRegistry([$provider]), $twig, new RequestStack());
    }
}
