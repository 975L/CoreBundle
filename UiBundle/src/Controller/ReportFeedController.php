<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Controller;

use c975L\ConfigBundle\Security\StatusKeyGuard;
use c975L\UiBundle\Entity\Report;
use c975L\UiBundle\Repository\ReportRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

// Hands visitor reports to the status console, read-only behind the same key, nothing leaving on its own
class ReportFeedController extends AbstractController
{
    // Reports given per call, the console asking again from the last one it got
    public const int LIMIT = 50;

    public function __construct(
        private readonly StatusKeyGuard $statusKeyGuard,
        private readonly ReportRepository $reportRepository,
    ) {
    }

    // No "methods" on the route, as on the status report: refusing costs one condition and says nothing
    #[Route('/status/reports', name: 'ui_report_feed')]
    public function feed(Request $request): Response
    {
        if (!$this->statusKeyGuard->isGranted($request)) {
            throw $this->createNotFoundException();
        }

        $after = max(0, $request->query->getInt('after'));
        $response = new JsonResponse(array_map(self::row(...), $this->reportRepository->findAfter($after, self::LIMIT)));

        // The body depends on a header: kept out of every store
        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-store');

        return $response;
    }

    // A report for console and agents, words as typed; the address never leaves the site, only whether one was left
    /** @return array<string, mixed> */
    public static function row(Report $report): array
    {
        return [
            'id' => $report->getId(),
            'createdAt' => $report->getCreatedAt()->format(\DateTimeInterface::ATOM),
            'type' => $report->getOwnerType(),
            'key' => $report->getOwnerKey(),
            'step' => $report->getStep(),
            'label' => $report->getLabel(),
            'where' => $report->getWhere(),
            'url' => $report->getUrl(),
            'message' => $report->getMessage(),
            'answerable' => null !== $report->getEmail(),
            'locale' => $report->getLocale(),
        ];
    }
}
