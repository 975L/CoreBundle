<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Templates;

use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\ArrayLoader;
use Twig\TwigFilter;
use Twig\TwigFunction;

// The maintenance page inlines its <style>, needing the nonce when csp_nonce() exists, and must render either way
class MaintenancePageStyleTest extends TestCase
{
    // A nonce present on style-src makes 'unsafe-inline' a no-op, so without this the page renders unstyled on every site having a CSP
    public function testTheStyleElementIsNoncedWhenTheSiteHasACsp(): void
    {
        $html = $this->render(true);

        $this->assertStringContainsString('<style nonce="style">', $html, 'The maintenance page no longer nonces its style element, so a CSP drops it.');
    }

    // csp_nonce() is NelmioSecurityBundle's, and it declares it only for a configured csp section - breaking here would take the site down at the very moment it is already down
    public function testThePageStillRendersWithNoNonceFunctionAvailable(): void
    {
        $html = $this->render(false);

        $this->assertStringContainsString('<style >', $html, 'The style element is gone along with the nonce.');
        $this->assertStringNotContainsString('nonce=', $html);
        $this->assertStringContainsString('label.maintenance', $html, 'The page itself no longer renders.');
    }

    // Stubs trans and csp_nonce(), with a template name per case since Twig resolves "guard" at compile time
    private function render(bool $withNonce): string
    {
        $name = $withNonce ? 'maintenance-nonced' : 'maintenance-bare';
        $source = (string) file_get_contents(\dirname(__DIR__, 2) . '/templates/maintenance/index.html.twig');

        $twig = new Environment(new ArrayLoader([$name => $source]));
        $twig->addFilter(new TwigFilter('trans', static fn (string $id): string => $id));

        if ($withNonce) {
            $twig->addFunction(new TwigFunction('csp_nonce', static fn (string $directive): string => $directive));
        }

        return $twig->render($name, []);
    }
}
