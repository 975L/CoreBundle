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

// Hands this site's status report to whoever holds its key, so a console can ask rather than wait.
//
// A site that pushes can only ever say what was true when it last spoke, and cannot say it is down - the receiver has to infer that from a silence, which takes days to become certain and reads as stale data in the meantime. Asked instead, the answer is true at the moment it is read, and no answer at all is itself the answer. Nothing is sent on its own anymore: this route is the whole of what leaves the site.
//
// Read-only and side-effect free, StatusReportBuilder being built that way - it can be asked as often as wanted, and asking it twice costs twice nothing.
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

        // The body depends on a header, so a shared cache holding it would serve one caller's report to the next. Kept out of every store rather than varying on the key, which would put a secret in a cache index
        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-store');

        return $response;
    }
}
