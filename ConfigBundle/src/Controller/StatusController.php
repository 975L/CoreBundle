<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Controller;

use c975L\ConfigBundle\Management\StatusReportBuilder;
use c975L\ConfigBundle\Security\StatusKeyGuard;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

// Read-only status report for the key holder, pulled on demand so silence means down, nothing pushed
class StatusController extends AbstractController
{
    // Kept here for the consoles that read it off this class (see StatusKeyGuard, which now owns it)
    public const KEY_HEADER = StatusKeyGuard::KEY_HEADER;

    public function __construct(
        private readonly StatusReportBuilder $statusReportBuilder,
        private readonly StatusKeyGuard $statusKeyGuard,
    ) {
    }

    // No "methods" on the route: a GET-only route answers 405 to a POST, which tells whoever asked that the url is real. Refusing here costs one condition and says nothing
    #[Route('/status/report', name: 'config_status_report')]
    public function report(Request $request): Response
    {
        // No usable key configured, no key given, wrong key - all the same answer, and none of them says which
        if (!$this->statusKeyGuard->isGranted($request)) {
            throw $this->createNotFoundException();
        }

        $response = new JsonResponse($this->statusReportBuilder->build());

        // Never cached since the body depends on a header, and varying on the key would put a secret in cache indexes
        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-store');

        return $response;
    }
}
