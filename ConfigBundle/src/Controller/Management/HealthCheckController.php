<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Controller\Management;

use c975L\ConfigBundle\Command\HealthCheckRunCommand;
use c975L\ConfigBundle\Entity\HealthCheckResult;
use c975L\ConfigBundle\Management\AiCrawlersHealthCheckProvider;
use c975L\ConfigBundle\Management\AlertBuilder;
use c975L\ConfigBundle\Management\BackupResultRecorder;
use c975L\ConfigBundle\Management\DatabaseLoadHealthCheckProvider;
use c975L\ConfigBundle\Management\HealthCheckAdviceBuilder;
use c975L\ConfigBundle\Management\HealthCheckReportBuilder;
use c975L\ConfigBundle\Management\HealthCheckRunner;
use c975L\ConfigBundle\Management\HealthCheckRunProgress;
use c975L\ConfigBundle\Management\HealthCheckTrendChartBuilder;
use c975L\ConfigBundle\Management\ObservatoryHealthCheckProvider;
use c975L\ConfigBundle\Management\SitemapRobotsHealthCheckProvider;
use c975L\ConfigBundle\Repository\HealthCheckResultRepository;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ConfigBundle\Service\Export\ExportFormat;
use c975L\ConfigBundle\Service\Export\TableExporter;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Console\Messenger\RunCommandMessage;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class HealthCheckController extends AbstractController
{
    // EasyAdmin prefixes this with the Dashboard's own route name, giving management_health_check_run
    public const RUN_ROUTE = 'management_health_check_run';

    // Same prefixing, giving management_health_check_acknowledge - the token the table's acknowledge button sends is minted under this very name (see _table.html.twig)
    public const ACKNOWLEDGE_ROUTE = 'management_health_check_acknowledge';

    // Site-wide health check kinds shown in "Site" section, merged with HealthCheckSiteWideInterface by siteWideKinds()
    private const array SITE_WIDE_KINDS = ['security-headers', 'security-misconfig', 'ssl-certificate', 'seo-files', 'redirect-chains', 'deployment', 'svg-fonts', 'files-ui', AiCrawlersHealthCheckProvider::KIND, DatabaseLoadHealthCheckProvider::KIND, BackupResultRecorder::KIND, SitemapRobotsHealthCheckProvider::KIND, ObservatoryHealthCheckProvider::KIND];

    public function __construct(
        private readonly HealthCheckResultRepository $healthCheckResultRepository,
        private readonly HealthCheckRunner $healthCheckRunner,
        private readonly AlertBuilder $alertBuilder,
        private readonly HealthCheckAdviceBuilder $healthCheckAdviceBuilder,
        private readonly HealthCheckReportBuilder $healthCheckReportBuilder,
        private readonly TableExporter $tableExporter,
        private readonly HealthCheckTrendChartBuilder $healthCheckTrendChartBuilder,
        private readonly ConfigServiceInterface $configService,
        private readonly TranslatorInterface $translator,
        private readonly MessageBusInterface $messageBus,
        private readonly HealthCheckRunProgress $healthCheckRunProgress,
        private readonly EntityManagerInterface $manager,
    ) {
    }

    // Health check page reading only persisted results, a GET never triggering a live check
    #[AdminRoute(path: '/health-check', name: 'health_check_index')]
    public function index(): Response
    {
        $this->denyAccessUnlessGranted($this->configService->get('site-role-admin'));

        // Run progress passed for the reload banner, polled before reading results so a last row is not missed
        $runProgress = $this->healthCheckRunProgress->poll();
        $runProgress = $runProgress && !$runProgress['finished'] ? $runProgress : null;

        $results = $this->healthCheckResultRepository->findLatestPerUrlAndKind();

        // Site-wide kinds are pulled into a "Site" section so they do not read as one page among many
        $siteResults = [];
        $pageResults = [];
        $siteWideKinds = $this->siteWideKinds();
        foreach ($results as $result) {
            if (\in_array($result->getKind(), $siteWideKinds, true)) {
                $siteResults[] = $result;
                continue;
            }
            $pageResults[] = $result;
        }

        return $this->render(
            '@c975LConfig/management/health_check/index.html.twig',
            [
                'results' => $pageResults,
                // Distinct kinds across the current page results, for the table's "kind" filter dropdown - computed here rather than in Twig, which has no built-in "unique" filter
                'kinds' => array_values(array_unique(array_map(static fn (HealthCheckResult $result) => $result->getKind(), $pageResults))),
                'siteResults' => $siteResults,
                'siteKinds' => array_values(array_unique(array_map(static fn (HealthCheckResult $result) => $result->getKind(), $siteResults))),
                // Full dashboard alert list, so configs providers need, like the pagespeed api key, show here too
                'alerts' => $this->alertBuilder->getAlerts(),
                'trendChart' => $this->healthCheckTrendChartBuilder->build(),
                // Shows the latest run date once, excluding frequent backup rows that would hide a stopped health check
                'lastCheckedAt' => $this->latestCheckedAt(array_filter(
                    $results,
                    static fn (HealthCheckResult $result) => BackupResultRecorder::KIND !== $result->getKind()
                )),
                // Built once for both tables, shared with the CRUD health check tabs so advice reads the same
                'advice' => $this->healthCheckAdviceBuilder->build($results),
                'runProgress' => $runProgress,
            ]
        );
    }

    // Queues one job per provider kind, since large providers would time out a request and persist nothing
    #[AdminRoute(
        path: '/health-check/run',
        name: 'health_check_run',
        options: ['methods' => ['POST']]
    )]
    public function run(Request $request): RedirectResponse
    {
        $this->denyAccessUnlessGranted($this->configService->get('site-role-admin'));

        if ($this->isCsrfTokenValid(self::RUN_ROUTE, $request->request->get('_token'))) {
            // One run per admin to avoid doubled load, session state leaving two admins able to stack runs
            if ($this->healthCheckRunProgress->isRunning()) {
                $this->addFlash('warning', $this->translator->trans('flash.health_check_already_running', [], 'config'));

                return $this->redirectToRoute('management_health_check_index');
            }

            $kinds = $this->healthCheckRunner->getKinds();

            // Set before dispatch, else a fast or sync worker records results predating the run, never seen finishing
            $this->healthCheckRunProgress->start($kinds);

            foreach ($kinds as $kind) {
                $this->messageBus->dispatch(new RunCommandMessage(HealthCheckRunCommand::NAME . ' --kind=' . $kind));
            }

            $this->addFlash('success', $this->translator->trans(
                'flash.health_check_queued',
                ['%count%' => \count($kinds)],
                'config',
            ));
        } else {
            $this->addFlash('danger', $this->translator->trans('flash.health_check_run_invalid_token', [], 'config'));
        }

        return $this->redirectToRoute('management_health_check_index');
    }

    // Toggles a row's acknowledgement instead of re-running checks, answering JSON so the page does not reload
    #[AdminRoute(
        path: '/health-check/{id}/acknowledge',
        name: 'health_check_acknowledge',
        options: ['methods' => ['POST'], 'requirements' => ['id' => '\\d+']]
    )]
    public function acknowledge(Request $request, int $id): JsonResponse
    {
        $this->denyAccessUnlessGranted($this->configService->get('site-role-admin'));

        if (!$this->isCsrfTokenValid(self::ACKNOWLEDGE_ROUTE, $request->request->get('_token') ?? $request->headers->get('X-CSRF-Token'))) {
            return $this->json(['error' => $this->translator->trans('flash.health_check_run_invalid_token', [], 'config')], Response::HTTP_BAD_REQUEST);
        }

        $result = $this->healthCheckResultRepository->find($id);
        if (null === $result) {
            return $this->json(['error' => $this->translator->trans('label.no_health_check', [], 'config')], Response::HTTP_NOT_FOUND);
        }

        $result->setAcknowledgedAt($result->isAcknowledged() ? null : new \DateTime());
        $this->manager->flush();

        return $this->json(['acknowledged' => $result->isAcknowledged()]);
    }

    // Progress of the queued run for the banner, returning a finished run when nothing is followed
    #[AdminRoute(path: '/health-check/progress', name: 'health_check_progress')]
    public function progress(): JsonResponse
    {
        $this->denyAccessUnlessGranted($this->configService->get('site-role-admin'));

        return $this->json(
            $this->healthCheckRunProgress->poll() ?? ['done' => 0, 'total' => 0, 'finished' => true, 'timedOut' => false]
        );
    }

    // The list above plus whatever the installed providers declare for themselves - one answer, so index() reads it once for the whole page
    private function siteWideKinds(): array
    {
        return array_values(array_unique([...self::SITE_WIDE_KINDS, ...$this->healthCheckRunner->getSiteWideKinds()]));
    }

    // Dated CSV of current results for RGAA/EAA audit trails, keeping site-wide kinds with a "kind" column
    #[AdminRoute(path: '/health-check/export', name: 'health_check_export')]
    public function exportCsv(): Response
    {
        $this->denyAccessUnlessGranted($this->configService->get('site-role-admin'));

        $rows = array_map(
            static fn (HealthCheckResult $result) => [
                'kind' => $result->getKind(),
                'url' => $result->getUrl(),
                'label' => $result->getLabel(),
                'status' => $result->getStatus(),
                'summary' => $result->getSummary(),
                'checkedAt' => $result->getCheckedAt()->format('Y-m-d H:i:s'),
                // Empty on all but the rows an admin declared dealt with - the export being the audit artefact, a row leaving the dashboard's default view must still say so here rather than simply disappear
                'acknowledgedAt' => $result->getAcknowledgedAt()?->format('Y-m-d H:i:s') ?? '',
            ],
            $this->healthCheckResultRepository->findLatestPerUrlAndKind(),
        );

        return $this->tableExporter->export(ExportFormat::Csv, 'health_check', $rows);
    }

    // Downloadable diagnosis report of rows needing action with checker details and versions, to hand over
    #[AdminRoute(path: '/health-check/report', name: 'health_check_report')]
    public function report(): Response
    {
        $this->denyAccessUnlessGranted($this->configService->get('site-role-admin'));

        $response = new JsonResponse($this->healthCheckReportBuilder->build());
        $response->setEncodingOptions(\JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE);

        // Dated like TableExporter files so they sort together, not using it since this is a document
        $response->headers->set('Content-Disposition', 'attachment; filename="health_check_report_' . date('Ymd_His') . '.json"');

        // The site's own state, read by whoever is fixing it: never a shared cache's to hold
        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-store');

        return $response;
    }

    // @param HealthCheckResult[] $results
    private function latestCheckedAt(array $results): ?\DateTimeInterface
    {
        if ([] === $results) {
            return null;
        }

        return max(array_map(static fn (HealthCheckResult $result) => $result->getCheckedAt(), $results));
    }
}
