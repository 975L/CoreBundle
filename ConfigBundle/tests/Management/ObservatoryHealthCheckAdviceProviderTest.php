<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Management;

use c975L\ConfigBundle\Entity\HealthCheckResult;
use c975L\ConfigBundle\Management\ObservatoryHealthCheckAdviceProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\Translation\TranslatorInterface;

class ObservatoryHealthCheckAdviceProviderTest extends TestCase
{
    private function advice(string $kind, array $details): array
    {
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnArgument(0);

        $result = new HealthCheckResult()->setKind($kind)->setUrl('https://example.com/')->setDetails($details);

        return new ObservatoryHealthCheckAdviceProvider($translator)->buildAdvice([$result]);
    }

    public function testFailedTestsLeadToThePublicReport(): void
    {
        $this->assertSame(
            ['observatory|https://example.com/' => [[
                'text' => 'label.health_check_advice_observatory',
                'url' => 'https://developer.mozilla.org/en-US/observatory/analyze?host=example.com',
            ]]],
            $this->advice('observatory', ['testsFailed' => 2]),
        );
    }

    public function testNothingIsAdvisedWithoutAFailedTestNorForAnotherKind(): void
    {
        $this->assertSame([], $this->advice('observatory', ['testsFailed' => 0]));
        $this->assertSame([], $this->advice('observatory', ['error' => 'timeout']));
        $this->assertSame([], $this->advice('backup', ['testsFailed' => 2]));
    }
}
