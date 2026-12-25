<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Controller;

use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ConfigBundle\Service\SiteLocales;
use c975L\ConfigBundle\Service\SiteUrlResolver;
use c975L\UiBundle\Service\LegalDocument;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

use function Symfony\Component\Clock\now;

// Tells whoever finds a flaw in the site where to report it (RFC 9116). Written from the settings, 404 while the site has no public contact address
class SecurityTxtController extends AbstractController
{
    private const int MAX_AGE = 3600;

    // The RFC asks for less than a year, the date moving on with each answer
    private const string EXPIRES = '+6 months';

    private const string POLICY_MODEL = 'france/data-security';

    public function __construct(
        private readonly ConfigServiceInterface $configService,
        private readonly SiteUrlResolver $siteUrlResolver,
        private readonly SiteLocales $siteLocales,
        private readonly LegalDocument $legalDocument,
    ) {
    }

    #[Route('/.well-known/security.txt', name: 'config_security_txt', methods: ['GET'])]
    public function __invoke(): Response
    {
        $email = trim((string) $this->configService->get('site-security-email')) ?: trim((string) $this->configService->get('site-contact-email'));

        // Validated, an address holding a line break would write a field of its own
        $contact = filter_var($email, \FILTER_VALIDATE_EMAIL);
        if (false === $contact) {
            throw $this->createNotFoundException();
        }

        $fields = [
            'Contact' => 'mailto:' . $contact,
            'Expires' => now(self::EXPIRES)->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z'),
            'Preferred-Languages' => str_replace('_', '-', implode(', ', $this->siteLocales->all())),
            'Canonical' => self::secure($this->siteUrlResolver->siteUrl(), '/.well-known/security.txt'),
            'Policy' => self::secure($this->legalDocument->publicUrl(self::POLICY_MODEL)),
        ];

        $content = '';
        foreach (array_filter($fields) as $name => $value) {
            $content .= $name . ': ' . $value . "\n";
        }

        $response = new Response($content, headers: ['Content-Type' => 'text/plain; charset=utf-8']);
        $response->setPublic()->setMaxAge(self::MAX_AGE);

        return $response;
    }

    // An address the file may name, the RFC allowing none but https
    private static function secure(?string $url, string $path = ''): ?string
    {
        return null !== $url && str_starts_with($url, 'https://') ? $url . $path : null;
    }
}
