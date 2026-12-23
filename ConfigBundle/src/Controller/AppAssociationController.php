<?php

/*
 * (c) 2026: 975L
 * (c) 2026: Laurent Marquet
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Controller;

use c975L\ConfigBundle\Service\MobileApp;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

// The two files a phone reads to know that an app is really this site's: without them, neither system lets the app use the passkeys and the passwords saved for the site, nor open its links. Written from the settings, 404 while the app is not declared
class AppAssociationController extends AbstractController
{
    // In seconds, both systems keeping the file a day on their side
    private const int MAX_AGE = 3600;

    public function __construct(
        private readonly MobileApp $mobileApp,
    ) {
    }

    // Apple's, whose name has no extension, with the addresses the app opens when the settings name any
    #[Route('/.well-known/apple-app-site-association', name: 'config_app_association_apple', methods: ['GET'])]
    public function apple(): Response
    {
        $appId = $this->mobileApp->iosAppId() ?? throw $this->createNotFoundException();

        $paths = array_map(static fn (string $path): array => ['/' => $path], $this->mobileApp->linkPaths());

        return self::answer([
            'webcredentials' => ['apps' => [$appId]],
            ...([] === $paths ? [] : ['applinks' => ['details' => [['appIDs' => [$appId], 'components' => $paths]]]]),
        ]);
    }

    // Android's, the app named with the certificates it is signed with
    #[Route('/.well-known/assetlinks.json', name: 'config_app_association_android', methods: ['GET'])]
    public function android(): Response
    {
        $package = $this->mobileApp->androidPackage();
        $fingerprints = $this->mobileApp->androidFingerprints();
        if (null === $package || [] === $fingerprints) {
            throw $this->createNotFoundException();
        }

        return self::answer([[
            'relation' => ['delegate_permission/common.handle_all_urls', 'delegate_permission/common.get_login_creds'],
            'target' => [
                'namespace' => 'android_app',
                'package_name' => $package,
                'sha256_cert_fingerprints' => array_map(static fn (string $fingerprint): string => implode(':', str_split($fingerprint, 2)), $fingerprints),
            ],
        ]]);
    }

    /** @param array<mixed> $content */
    private static function answer(array $content): JsonResponse
    {
        $response = new JsonResponse($content);
        $response->setEncodingOptions($response->getEncodingOptions() | \JSON_UNESCAPED_SLASHES);
        $response->setPublic()->setMaxAge(self::MAX_AGE);

        return $response;
    }
}
