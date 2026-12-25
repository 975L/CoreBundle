<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Twig;

use c975L\ConfigBundle\Service\SecurityMeasures;
use c975L\ConfigBundle\Twig\SecurityMeasureExtension;
use PHPUnit\Framework\TestCase;
use Twig\Extension\AttributeExtension;

class SecurityMeasureExtensionTest extends TestCase
{
    // The name the legal models call, a rename breaking them only once rendered
    public function testItExposesTheSecurityMeasureFunction(): void
    {
        $functions = new AttributeExtension(SecurityMeasureExtension::class)->getFunctions();

        $this->assertCount(1, $functions);
        $this->assertSame('security_measure', $functions[0]->getName());
    }

    // The extension adds nothing of its own to the service's answer
    public function testItAnswersWhatTheServiceSees(): void
    {
        $measures = $this->createStub(SecurityMeasures::class);
        $measures->method('has')->willReturnCallback(static fn (string $measure): bool => 'csp' === $measure);
        $extension = new SecurityMeasureExtension($measures);

        $this->assertTrue($extension->has('csp'));
        $this->assertFalse($extension->has('backup'));
    }
}
