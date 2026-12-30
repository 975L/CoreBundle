<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Security;

use c975L\ConfigBundle\Security\CookieNonceGenerator;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;

// CookieNonceGenerator stays out of the imported services.yaml, else apps without NelmioSecurityBundle fail to compile
class CookieNonceGeneratorRegistrationTest extends TestCase
{
    private const string CONFIG_DIR = __DIR__ . '/../../config';

    // The always-imported file must not mention it
    public function testMainServicesFileDoesNotRegisterIt(): void
    {
        // PARSE_CUSTOM_TAGS: services.yaml uses !tagged_iterator, which the parser rejects otherwise
        $services = Yaml::parseFile(self::CONFIG_DIR . '/services.yaml', Yaml::PARSE_CUSTOM_TAGS)['services'];

        $this->assertArrayNotHasKey(CookieNonceGenerator::class, $services);
    }

    // The file imported by c975LConfigBundle::loadExtension only when the interface exists carries the decoration
    public function testConditionalFileRegistersTheDecoration(): void
    {
        $definition = Yaml::parseFile(self::CONFIG_DIR . '/services_nelmio.yaml')['services'][CookieNonceGenerator::class];

        $this->assertSame('nelmio_security.nonce_generator', $definition['decorates']);
        $this->assertSame('ignore', $definition['decoration_on_invalid']);
        $this->assertTrue($definition['autowire']);
    }
}
