<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Twig;

use c975L\UiBundle\Service\ReportPolicy;
use c975L\UiBundle\Twig\ReportRuntime;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

class ReportRuntimeTest extends TestCase
{
    private function runtime(bool $enabled, ?UrlGeneratorInterface $urlGenerator = null): ReportRuntime
    {
        $policy = $this->createStub(ReportPolicy::class);
        $policy->method('isEnabled')->willReturn($enabled);

        return new ReportRuntime($policy, $urlGenerator ?? $this->createStub(UrlGeneratorInterface::class), new Environment(new ArrayLoader(['@c975LUi/components/Report/Link.html.twig' => '{{ url }}|{{ step }}'])));
    }

    // Nothing drawn where a level closes reports
    public function testNothingWhereClosed(): void
    {
        $this->assertSame('', $this->runtime(false)->link('page', 12));
    }

    // The fold leads to the report route of the thing and step given, an integer id read as its key
    public function testTheFoldLeadsToTheThing(): void
    {
        $urlGenerator = $this->createMock(UrlGeneratorInterface::class);
        $urlGenerator->expects($this->once())->method('generate')->with('ui_report_new', ['type' => 'page', 'key' => '12', 'step' => 3])->willReturn('/report/page/12/3');

        $this->assertSame('/report/page/12/3|3', $this->runtime(true, $urlGenerator)->link('page', 12, 3));
    }

    // A key, a type or a step the route refuses draws nothing rather than failing the page
    public function testNothingForWhatTheRouteRefuses(): void
    {
        $runtime = $this->runtime(true);

        $this->assertSame('', $runtime->link('page', 'item-1/2'));
        $this->assertSame('', $runtime->link('page', str_repeat('a', 101)));
        $this->assertSame('', $runtime->link('Page', 12));
        $this->assertSame('', $runtime->link('page', 12, 10000));
        $this->assertSame('', $runtime->link('page', 12, -1));
    }
}
