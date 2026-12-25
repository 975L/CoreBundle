<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Controller;

use c975L\ConfigBundle\Controller\SecurityTxtController;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ConfigBundle\Service\SiteLocales;
use c975L\ConfigBundle\Service\SiteUrlResolver;
use c975L\UiBundle\Service\LegalDocument;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class SecurityTxtControllerTest extends TestCase
{
    use ClockSensitiveTrait;

    private function controller(array $configs, ?string $policy = null): SecurityTxtController
    {
        $configService = $this->createStub(ConfigServiceInterface::class);
        $configService->method('get')->willReturnCallback(static fn (string $slug): ?string => $configs[$slug] ?? null);

        $legalDocument = $this->createStub(LegalDocument::class);
        $legalDocument->method('publicUrl')->willReturn($policy);

        return new SecurityTxtController($configService, new SiteUrlResolver($configService), new SiteLocales(['fr', 'en', 'pt_BR'], 'fr'), $legalDocument);
    }

    public function testEveryFieldComesFromTheSite(): void
    {
        self::mockTime('2026-12-25 10:00:00 UTC');

        $response = $this->controller(
            ['site-contact-email' => ' contact@example.com ', 'site-url' => 'https://example.com/'],
            'https://example.com/pages/data-security',
        )();

        $this->assertSame(
            "Contact: mailto:contact@example.com\n"
            . "Expires: 2027-06-25T10:00:00Z\n"
            . "Preferred-Languages: fr, en, pt-BR\n"
            . "Canonical: https://example.com/.well-known/security.txt\n"
            . "Policy: https://example.com/pages/data-security\n",
            $response->getContent(),
        );
        $this->assertSame('text/plain; charset=utf-8', $response->headers->get('Content-Type'));
        $this->assertSame('max-age=3600, public', $response->headers->get('Cache-Control'));
    }

    // A site looked after by someone else sends the reports there, its own contact address staying on its legal pages
    public function testTheSecurityAddressComesBeforeTheContactOne(): void
    {
        $configs = ['site-contact-email' => 'contact@example.com', 'site-url' => 'https://example.com'];

        $this->assertStringContainsString("Contact: mailto:security@example.org\n", (string) $this->controller($configs + ['site-security-email' => 'security@example.org'])()->getContent());
        $this->assertStringContainsString("Contact: mailto:contact@example.com\n", (string) $this->controller($configs + ['site-security-email' => ' '])()->getContent());
    }

    // The RFC allows no address but https
    public function testAnAddressMissingOrNotSecureIsLeftOut(): void
    {
        $content = (string) $this->controller(['site-contact-email' => 'contact@example.com', 'site-url' => 'http://example.com'], 'http://example.com/pages/data-security')()->getContent();

        $this->assertStringNotContainsString('Canonical', $content);
        $this->assertStringNotContainsString('Policy', $content);
        $this->assertStringNotContainsString('Policy', (string) $this->controller(['site-contact-email' => 'contact@example.com'])()->getContent());
    }

    // An address holding a line break would write a field of its own
    #[DataProvider('unusableContacts')]
    public function testASiteWithoutAUsableContactHasNoFile(?string $contact): void
    {
        $this->expectException(NotFoundHttpException::class);

        $this->controller(['site-contact-email' => $contact, 'site-url' => 'https://example.com'])();
    }

    public static function unusableContacts(): iterable
    {
        yield 'none' => [null];
        yield 'not an address' => ['contact'];
        yield 'line break' => ["contact@example.com\nPolicy: https://elsewhere.example"];
    }
}
