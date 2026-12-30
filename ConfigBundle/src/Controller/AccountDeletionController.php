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
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

// Public account deletion instructions, the address stores like Google Play require
class AccountDeletionController extends AbstractController
{
    public function __construct(
        private readonly ConfigServiceInterface $configService,
    ) {
    }

    // The steps and the data erased or kept, then the way to the deletion itself
    #[Route('/account/deletion', name: 'config_account_deletion', methods: ['GET'])]
    public function deletion(): Response
    {
        return $this->render('@c975LConfig/account/deletion.html.twig', [
            'siteName' => (string) $this->configService->get('site-name'),
        ]);
    }
}
