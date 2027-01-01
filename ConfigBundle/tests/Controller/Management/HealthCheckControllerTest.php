<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Controller\Management;

use c975L\ConfigBundle\Controller\Management\HealthCheckController;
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
use c975L\ConfigBundle\Repository\HealthCheckResultRepository;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ConfigBundle\Service\Export\ExportFormat;
use c975L\ConfigBundle\Service\Export\TableExporter;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;

class HealthCheckControllerTest extends TestCase
{
    use ControllerContainerTestTrait;

    private function createConfigService(): ConfigServiceInterface
    {
        $configService = $this->createStub(ConfigServiceInterface::class);
        $configService->method('get')->willReturn('site-role-admin');

        return $configService;
    }

    private function createTranslator(): TranslatorInterface
    {
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnArgument(0);

        return $translator;
    }

    private function createAlertBuilder(array $alerts = []): AlertBuilder
    {
        $alertBuilder = $this->createStub(AlertBuilder::class);
        $alertBuilder->method('getAlerts')->willReturn($alerts);

        return $alertBuilder;
    }

    private function createAdviceBuilder(array $advice = []): HealthCheckAdviceBuilder
    {
        $adviceBuilder = $this->createStub(HealthCheckAdviceBuilder::class);
        $adviceBuilder->method('build')->willReturn($advice);

        return $adviceBuilder;
    }

    private function createTableExporter(): TableExporter
    {
        return $this->createStub(TableExporter::class);
    }

    private function createReportBuilder(array $report = []): HealthCheckReportBuilder
    {
        $reportBuilder = $this->createStub(HealthCheckReportBuilder::class);
        $reportBuilder->method('build')->willReturn($report);

        return $reportBuilder;
    }

    private function createMessageBus(): MessageBusInterface
    {
        $messageBus = $this->createStub(MessageBusInterface::class);
        $messageBus->method('dispatch')->willReturnCallback(static fn (object $message): Envelope => new Envelope($message));

        return $messageBus;
    }

    private function createRunProgress(?array $progress = null): HealthCheckRunProgress
    {
        $runProgress = $this->createStub(HealthCheckRunProgress::class);
        $runProgress->method('poll')->willReturn($progress);

        return $runProgress;
    }

    private function createManager(): EntityManagerInterface
    {
        return $this->createStub(EntityManagerInterface::class);
    }

    private function createTrendChartBuilder(): HealthCheckTrendChartBuilder
    {
        $builder = $this->createStub(HealthCheckTrendChartBuilder::class);
        $builder->method('build')->willReturn(null);

        return $builder;
    }

    // The latest rows as the repository hands them to the page: summed per kind, the site-wide ones and the others each by batch
    /** @param HealthCheckResult[] $results */
    private function createResultRepository(array $results): HealthCheckResultRepository
    {
        $summary = [];
        foreach ($results as $result) {
            $summary[$result->getKind()] = ['count' => ($summary[$result->getKind()]['count'] ?? 0) + 1, 'actionable' => 0, 'lastCheckedAt' => $result->getCheckedAt()];
        }
        ksort($summary);

        $repository = $this->createStub(HealthCheckResultRepository::class);
        $repository->method('summarizeLatestPerKind')->willReturn($summary);
        $repository->method('findLatestOfKinds')->willReturnCallback(static fn (array $kinds, int $offset = 0, ?int $limit = null): array => \array_slice(array_values(array_filter($results, static fn (HealthCheckResult $result): bool => \in_array($result->getKind(), $kinds, true))), $offset, $limit));
        $repository->method('findLatestBatchExceptKinds')->willReturnCallback(static fn (array $kinds): array => array_values(array_filter($results, static fn (HealthCheckResult $result): bool => !\in_array($result->getKind(), $kinds, true))));

        return $repository;
    }

    public function testIndexRendersTemplateWithLatestResultsAndAlerts(): void
    {
        $resultA = new HealthCheckResult()->setKind('pagespeed')->setUrl('https://example.com/')->setStatus(HealthCheckResult::STATUS_OK)->setSummary('ok')->setCheckedAt(new \DateTime('2026-07-24 10:00:00'));
        $resultB = new HealthCheckResult()->setKind('w3c')->setUrl('https://example.com/contact/')->setStatus(HealthCheckResult::STATUS_OK)->setSummary('ok')->setCheckedAt(new \DateTime('2026-07-24 10:05:00'));

        $healthCheckResultRepository = $this->createResultRepository([$resultA, $resultB]);

        $twig = $this->createMock(Environment::class);
        $twig->expects($this->once())
            ->method('render')
            ->with(
                '@c975LConfig/management/health_check/index.html.twig',
                [
                    'results' => [$resultA, $resultB],
                    'kinds' => ['pagespeed', 'w3c'],
                    'pagesTotal' => 2,
                    'pagesActionable' => 0,
                    'siteResults' => [],
                    'siteKinds' => [],
                    'siteTotal' => 0,
                    'siteActionable' => 0,
                    'alerts' => ['danger' => ['some-alert']],
                    'trendChart' => null,
                    'lastCheckedAt' => $resultB->getCheckedAt(),
                    'advice' => [],
                    'runProgress' => null,
                ],
            )
            ->willReturn('<html></html>');

        $controller = new HealthCheckController(
            $healthCheckResultRepository,
            $this->createStub(HealthCheckRunner::class),
            $this->createAlertBuilder(['danger' => ['some-alert']]),
            $this->createAdviceBuilder(),
            $this->createReportBuilder(),
            $this->createTableExporter(),
            $this->createTrendChartBuilder(),
            $this->createConfigService(),
            $this->createTranslator(),
            $this->createMessageBus(),
            $this->createRunProgress(),
            $this->createManager(),
        );
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(true),
            'twig' => $twig,
        ]));

        $response = $controller->index();

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('<html></html>', $response->getContent());
    }

    public function testIndexPullsSiteWideKindsOutOfTheTableResults(): void
    {
        $pagespeedResult = new HealthCheckResult()->setKind('pagespeed')->setUrl('https://example.com/')->setStatus(HealthCheckResult::STATUS_OK)->setSummary('ok')->setCheckedAt(new \DateTime('2026-07-24 10:00:00'));
        $securityHeadersResult = new HealthCheckResult()->setKind('security-headers')->setUrl('https://example.com/')->setStatus(HealthCheckResult::STATUS_OK)->setSummary('6/6')->setCheckedAt(new \DateTime('2026-07-24 10:00:00'));
        // What the deployed site hands to an anonymous visitor (debug tooling, sensitive files, cookie flags): the server's own configuration, so one row for the whole site
        $securityMisconfigResult = new HealthCheckResult()->setKind('security-misconfig')->setUrl('https://example.com')->setStatus(HealthCheckResult::STATUS_OK)->setSummary('9 paths checked')->setCheckedAt(new \DateTime('2026-07-24 10:00:00'));
        $sslCertificateResult = new HealthCheckResult()->setKind('ssl-certificate')->setUrl('https://example.com')->setStatus(HealthCheckResult::STATUS_OK)->setSummary('89 days left')->setCheckedAt(new \DateTime('2026-07-24 10:00:00'));
        // Checked once for the whole site (http/https redirection, 404 page), not once per page
        $deploymentResult = new HealthCheckResult()->setKind('deployment')->setUrl('https://example.com')->setStatus(HealthCheckResult::STATUS_OK)->setSummary('4/4')->setCheckedAt(new \DateTime('2026-07-24 10:00:00'));
        // The database server's own counters: one row for the whole site, never one per page
        $databaseLoadResult = new HealthCheckResult()->setKind(DatabaseLoadHealthCheckProvider::KIND)->setUrl('https://example.com')->setStatus(HealthCheckResult::STATUS_OK)->setSummary('12 tx/s')->setCheckedAt(new \DateTime('2026-07-24 10:00:00'));
        // Contributed by SiteBundle, and site-wide all the same: the uploaded svg files, not the pages serving them
        $svgFontsResult = new HealthCheckResult()->setKind('svg-fonts')->setUrl('https://example.com')->setStatus(HealthCheckResult::STATUS_OK)->setSummary('3 files')->setCheckedAt(new \DateTime('2026-07-24 10:00:00'));
        // The crawlers this site blocks against the community list: one row for the whole site, the robots.txt holding them being site-wide itself
        $aiCrawlersResult = new HealthCheckResult()->setKind(AiCrawlersHealthCheckProvider::KIND)->setUrl('https://example.com')->setStatus(HealthCheckResult::STATUS_OK)->setSummary('up to date')->setCheckedAt(new \DateTime('2026-07-24 10:00:00'));
        // The grade Mozilla's Observatory gives to the host, never to a page
        $observatoryResult = new HealthCheckResult()->setKind(ObservatoryHealthCheckProvider::KIND)->setUrl('https://example.com')->setStatus(HealthCheckResult::STATUS_OK)->setSummary('A+')->setCheckedAt(new \DateTime('2026-07-24 10:00:00'));

        $healthCheckResultRepository = $this->createResultRepository([$pagespeedResult, $securityHeadersResult, $securityMisconfigResult, $sslCertificateResult, $deploymentResult, $databaseLoadResult, $svgFontsResult, $aiCrawlersResult, $observatoryResult]);

        $twig = $this->createMock(Environment::class);
        $twig->expects($this->once())
            ->method('render')
            ->with(
                '@c975LConfig/management/health_check/index.html.twig',
                [
                    'results' => [$pagespeedResult],
                    'kinds' => ['pagespeed'],
                    'pagesTotal' => 1,
                    'pagesActionable' => 0,
                    'siteResults' => [$securityHeadersResult, $securityMisconfigResult, $sslCertificateResult, $deploymentResult, $databaseLoadResult, $svgFontsResult, $aiCrawlersResult, $observatoryResult],
                    'siteKinds' => [AiCrawlersHealthCheckProvider::KIND, DatabaseLoadHealthCheckProvider::KIND, 'deployment', ObservatoryHealthCheckProvider::KIND, 'security-headers', 'security-misconfig', 'ssl-certificate', 'svg-fonts'],
                    'siteTotal' => 8,
                    'siteActionable' => 0,
                    'alerts' => [],
                    'trendChart' => null,
                    'lastCheckedAt' => $pagespeedResult->getCheckedAt(),
                    'advice' => [],
                    'runProgress' => null,
                ],
            )
            ->willReturn('<html></html>');

        $controller = new HealthCheckController(
            $healthCheckResultRepository,
            $this->createStub(HealthCheckRunner::class),
            $this->createAlertBuilder([]),
            $this->createAdviceBuilder(),
            $this->createReportBuilder(),
            $this->createTableExporter(),
            $this->createTrendChartBuilder(),
            $this->createConfigService(),
            $this->createTranslator(),
            $this->createMessageBus(),
            $this->createRunProgress(),
            $this->createManager(),
        );
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(true),
            'twig' => $twig,
        ]));

        $controller->index();
    }

    // Frequent backup rows would keep the page date fresh after health checks stopped, the failure the date exists to show
    public function testIndexIgnoresTheBackupRowsWhenDatingTheLastCheck(): void
    {
        $pagespeedResult = new HealthCheckResult()->setKind('pagespeed')->setUrl('https://example.com/')->setStatus(HealthCheckResult::STATUS_OK)->setSummary('ok')->setCheckedAt(new \DateTime('2026-07-20 10:00:00'));
        $backupResult = new HealthCheckResult()->setKind(BackupResultRecorder::KIND)->setUrl('https://example.com')->setStatus(HealthCheckResult::STATUS_OK)->setSummary('ok')->setCheckedAt(new \DateTime('2026-07-24 04:00:00'));

        $healthCheckResultRepository = $this->createResultRepository([$pagespeedResult, $backupResult]);

        $twig = $this->createMock(Environment::class);
        $twig->expects($this->once())
            ->method('render')
            ->with(
                '@c975LConfig/management/health_check/index.html.twig',
                [
                    'results' => [$pagespeedResult],
                    'kinds' => ['pagespeed'],
                    'pagesTotal' => 1,
                    'pagesActionable' => 0,
                    'siteResults' => [$backupResult],
                    'siteKinds' => [BackupResultRecorder::KIND],
                    'siteTotal' => 1,
                    'siteActionable' => 0,
                    'alerts' => [],
                    'trendChart' => null,
                    'lastCheckedAt' => $pagespeedResult->getCheckedAt(),
                    'advice' => [],
                    'runProgress' => null,
                ],
            )
            ->willReturn('<html></html>');

        $controller = new HealthCheckController(
            $healthCheckResultRepository,
            $this->createStub(HealthCheckRunner::class),
            $this->createAlertBuilder([]),
            $this->createAdviceBuilder(),
            $this->createReportBuilder(),
            $this->createTableExporter(),
            $this->createTrendChartBuilder(),
            $this->createConfigService(),
            $this->createTranslator(),
            $this->createMessageBus(),
            $this->createRunProgress(),
            $this->createManager(),
        );
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(true),
            'twig' => $twig,
        ]));

        $controller->index();
    }

    // A site-wide kind may record hundreds of rows: the page carries the first batch and the number of them all
    public function testIndexCarriesTheFirstBatchOfTheSiteSection(): void
    {
        $results = array_map(static fn (int $i): HealthCheckResult => new HealthCheckResult()->setKind('redirect-chains')->setUrl('https://example.com/item-' . $i)->setStatus(HealthCheckResult::STATUS_OK)->setCheckedAt(new \DateTime('2026-07-24 10:00:00')), range(1, 91));

        $twig = $this->createMock(Environment::class);
        $twig->expects($this->once())
            ->method('render')
            ->with($this->anything(), $this->callback(static fn (array $context): bool => 90 === \count($context['siteResults']) && 91 === $context['siteTotal'] && [] === $context['results']))
            ->willReturn('<html></html>');

        $this->rowsThrough($this->createResultRepository($results), $twig, true)->index();
    }

    public function testIndexPassesNullLastCheckedAtWhenThereAreNoResults(): void
    {
        $healthCheckResultRepository = $this->createResultRepository([]);

        $twig = $this->createMock(Environment::class);
        $twig->expects($this->once())
            ->method('render')
            ->with(
                '@c975LConfig/management/health_check/index.html.twig',
                [
                    'results' => [],
                    'kinds' => [],
                    'pagesTotal' => 0,
                    'pagesActionable' => 0,
                    'siteResults' => [],
                    'siteKinds' => [],
                    'siteTotal' => 0,
                    'siteActionable' => 0,
                    'alerts' => [],
                    'trendChart' => null,
                    'lastCheckedAt' => null,
                    'advice' => [],
                    'runProgress' => null,
                ],
            )
            ->willReturn('<html></html>');

        $controller = new HealthCheckController(
            $healthCheckResultRepository,
            $this->createStub(HealthCheckRunner::class),
            $this->createAlertBuilder([]),
            $this->createAdviceBuilder(),
            $this->createReportBuilder(),
            $this->createTableExporter(),
            $this->createTrendChartBuilder(),
            $this->createConfigService(),
            $this->createTranslator(),
            $this->createMessageBus(),
            $this->createRunProgress(),
            $this->createManager(),
        );
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(true),
            'twig' => $twig,
        ]));

        $controller->index();
    }

    // The banner has to be rendered by the page itself, not by a flash message: it survives the reloads it triggers itself as each check lands
    public function testIndexPassesTheQueuedRunProgressWhileChecksAreStillLanding(): void
    {
        $healthCheckResultRepository = $this->createResultRepository([]);

        $progress = ['done' => 3, 'total' => 12, 'finished' => false, 'timedOut' => false];

        $twig = $this->createMock(Environment::class);
        $twig->expects($this->once())
            ->method('render')
            ->with(
                '@c975LConfig/management/health_check/index.html.twig',
                $this->callback(static fn (array $parameters) => $progress === $parameters['runProgress']),
            )
            ->willReturn('<html></html>');

        $controller = new HealthCheckController(
            $healthCheckResultRepository,
            $this->createStub(HealthCheckRunner::class),
            $this->createAlertBuilder([]),
            $this->createAdviceBuilder(),
            $this->createReportBuilder(),
            $this->createTableExporter(),
            $this->createTrendChartBuilder(),
            $this->createConfigService(),
            $this->createTranslator(),
            $this->createMessageBus(),
            $this->createRunProgress($progress),
            $this->createManager(),
        );
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(true),
            'twig' => $twig,
        ]));

        $controller->index();
    }

    // The reload that follows the last job must come back to a page with no banner left on it, and stop polling
    public function testIndexPassesNoRunProgressOnceTheQueuedRunIsOver(): void
    {
        $healthCheckResultRepository = $this->createResultRepository([]);

        $twig = $this->createMock(Environment::class);
        $twig->expects($this->once())
            ->method('render')
            ->with(
                '@c975LConfig/management/health_check/index.html.twig',
                $this->callback(static fn (array $parameters) => null === $parameters['runProgress']),
            )
            ->willReturn('<html></html>');

        $controller = new HealthCheckController(
            $healthCheckResultRepository,
            $this->createStub(HealthCheckRunner::class),
            $this->createAlertBuilder([]),
            $this->createAdviceBuilder(),
            $this->createReportBuilder(),
            $this->createTableExporter(),
            $this->createTrendChartBuilder(),
            $this->createConfigService(),
            $this->createTranslator(),
            $this->createMessageBus(),
            $this->createRunProgress(['done' => 12, 'total' => 12, 'finished' => true, 'timedOut' => false]),
            $this->createManager(),
        );
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(true),
            'twig' => $twig,
        ]));

        $controller->index();
    }

    // Polled before reading results, else a row landing between would be missing with the run seen finished and no banner to reload
    public function testIndexPollsTheQueuedRunBeforeReadingTheResults(): void
    {
        $calls = [];

        $healthCheckResultRepository = $this->createStub(HealthCheckResultRepository::class);
        $healthCheckResultRepository->method('summarizeLatestPerKind')->willReturnCallback(static function () use (&$calls): array {
            $calls[] = 'summarizeLatestPerKind';

            return [];
        });

        $healthCheckRunProgress = $this->createStub(HealthCheckRunProgress::class);
        $healthCheckRunProgress->method('poll')->willReturnCallback(static function () use (&$calls): ?array {
            $calls[] = 'poll';

            return null;
        });

        $twig = $this->createStub(Environment::class);
        $twig->method('render')->willReturn('<html></html>');

        $controller = new HealthCheckController(
            $healthCheckResultRepository,
            $this->createStub(HealthCheckRunner::class),
            $this->createAlertBuilder(),
            $this->createAdviceBuilder(),
            $this->createReportBuilder(),
            $this->createTableExporter(),
            $this->createTrendChartBuilder(),
            $this->createConfigService(),
            $this->createTranslator(),
            $this->createMessageBus(),
            $healthCheckRunProgress,
            $this->createManager(),
        );
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(true),
            'twig' => $twig,
        ]));

        $controller->index();

        $this->assertSame(['poll', 'summarizeLatestPerKind'], $calls);
    }

    // The batches the table loads afterwards: the page rows alone, from the offset it stands at, with their own advice
    public function testRowsRendersTheNextBatchOfThePages(): void
    {
        $result = new HealthCheckResult()->setKind('w3c-css')->setUrl('https://example.com/')->setStatus(HealthCheckResult::STATUS_WARNING);

        $healthCheckResultRepository = $this->createMock(HealthCheckResultRepository::class);
        $healthCheckResultRepository->expects($this->once())
            ->method('findLatestBatchExceptKinds')
            ->with($this->callback(static fn (array $kinds): bool => \in_array('ssl-certificate', $kinds, true) && \in_array('catalog-integrity', $kinds, true)), 90, 90)
            ->willReturn([$result]);

        $twig = $this->createMock(Environment::class);
        $twig->expects($this->once())
            ->method('render')
            ->with('@c975LConfig/management/health_check/_rows.html.twig', ['results' => [$result], 'advice' => ['w3c-css|https://example.com/' => []], 'group' => true])
            ->willReturn('<tr></tr>');

        $this->assertSame('<tr></tr>', $this->rowsThrough($healthCheckResultRepository, $twig, true)->rows(90)->getContent());
    }

    // The site section asks for its own batches, its rows leading to the back office rather than grouped by page
    public function testRowsRendersTheNextBatchOfTheSiteSection(): void
    {
        $result = new HealthCheckResult()->setKind('redirect-chains')->setUrl('https://example.com/old')->setStatus(HealthCheckResult::STATUS_OK);

        $healthCheckResultRepository = $this->createMock(HealthCheckResultRepository::class);
        $healthCheckResultRepository->expects($this->never())->method('findLatestBatchExceptKinds');
        $healthCheckResultRepository->expects($this->once())
            ->method('findLatestOfKinds')
            ->with($this->callback(static fn (array $kinds): bool => \in_array('redirect-chains', $kinds, true) && \in_array('catalog-integrity', $kinds, true)), 90, 90)
            ->willReturn([$result]);

        $twig = $this->createMock(Environment::class);
        $twig->expects($this->once())
            ->method('render')
            ->with('@c975LConfig/management/health_check/_rows.html.twig', ['results' => [$result], 'advice' => ['w3c-css|https://example.com/' => []], 'group' => false])
            ->willReturn('<tr></tr>');

        $this->assertSame('<tr></tr>', $this->rowsThrough($healthCheckResultRepository, $twig, true)->rows(90, true)->getContent());
    }

    // An offset typed by hand below zero reads from the start instead of failing in the database
    public function testRowsReadsFromTheStartOnANegativeOffset(): void
    {
        $healthCheckResultRepository = $this->createMock(HealthCheckResultRepository::class);
        $healthCheckResultRepository->expects($this->once())->method('findLatestBatchExceptKinds')->with($this->anything(), 0, 90)->willReturn([]);

        $this->assertSame(200, $this->rowsThrough($healthCheckResultRepository, $this->createStub(Environment::class), true)->rows(-5)->getStatusCode());
    }

    public function testRowsDeniesAccessWhenNotGranted(): void
    {
        $healthCheckResultRepository = $this->createMock(HealthCheckResultRepository::class);
        $healthCheckResultRepository->expects($this->never())->method('findLatestBatchExceptKinds');

        $this->expectException(AccessDeniedException::class);
        $this->rowsThrough($healthCheckResultRepository, $this->createStub(Environment::class), false)->rows();
    }

    // A controller ready to answer a batch of rows, a provider having declared a site-wide kind of its own
    private function rowsThrough(HealthCheckResultRepository $healthCheckResultRepository, Environment $twig, bool $granted): HealthCheckController
    {
        $healthCheckRunner = $this->createStub(HealthCheckRunner::class);
        $healthCheckRunner->method('getSiteWideKinds')->willReturn(['catalog-integrity']);

        $controller = new HealthCheckController(
            $healthCheckResultRepository,
            $healthCheckRunner,
            $this->createAlertBuilder(),
            $this->createAdviceBuilder(['w3c-css|https://example.com/' => []]),
            $this->createReportBuilder(),
            $this->createTableExporter(),
            $this->createTrendChartBuilder(),
            $this->createConfigService(),
            $this->createTranslator(),
            $this->createMessageBus(),
            $this->createRunProgress(),
            $this->createManager(),
        );
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker($granted),
            'twig' => $twig,
        ]));

        return $controller;
    }

    public function testIndexDeniesAccessWhenNotGranted(): void
    {
        $this->expectException(AccessDeniedException::class);

        $controller = new HealthCheckController(
            $this->createStub(HealthCheckResultRepository::class),
            $this->createStub(HealthCheckRunner::class),
            $this->createAlertBuilder(),
            $this->createAdviceBuilder(),
            $this->createReportBuilder(),
            $this->createTableExporter(),
            $this->createTrendChartBuilder(),
            $this->createConfigService(),
            $this->createTranslator(),
            $this->createMessageBus(),
            $this->createRunProgress(),
            $this->createManager(),
        );
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(false),
        ]));

        $controller->index();
    }

    // One job per kind, and the very command the scheduler already runs - never the run itself, which no admin request can wait for
    public function testRunQueuesOneCommandPerKindAndAddsFlashWhenTokenIsValid(): void
    {
        $healthCheckRunner = $this->createMock(HealthCheckRunner::class);
        $healthCheckRunner->expects($this->never())->method('run');
        $healthCheckRunner->method('getKinds')->willReturn(['pagespeed', 'urls-gallery']);

        $dispatched = [];
        $messageBus = $this->createMock(MessageBusInterface::class);
        $messageBus->expects($this->exactly(2))
            ->method('dispatch')
            ->willReturnCallback(static function (object $message) use (&$dispatched): Envelope {
                $dispatched[] = (string) $message;

                return new Envelope($message);
            });

        // Followed from the moment the jobs are queued, the page having no other way of telling a run still going from a worker that was never started
        $healthCheckRunProgress = $this->createMock(HealthCheckRunProgress::class);
        $healthCheckRunProgress->expects($this->once())->method('start')->with(['pagespeed', 'urls-gallery']);

        $controller = new HealthCheckController(
            $this->createStub(HealthCheckResultRepository::class),
            $healthCheckRunner,
            $this->createAlertBuilder(),
            $this->createAdviceBuilder(),
            $this->createReportBuilder(),
            $this->createTableExporter(),
            $this->createTrendChartBuilder(),
            $this->createConfigService(),
            $this->createTranslator(),
            $messageBus,
            $healthCheckRunProgress,
            $this->createManager(),
        );
        [$requestStack, $session] = $this->createRequestStackWithSession();
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(true),
            'security.csrf.token_manager' => $this->createCsrfTokenManager(true),
            'router' => $this->createRouter(),
            'request_stack' => $requestStack,
        ]));

        $response = $controller->run(new Request([], ['_token' => 'valid-token']));

        $this->assertSame(
            ['c975l:health-check:run --kind=pagespeed', 'c975l:health-check:run --kind=urls-gallery'],
            $dispatched,
        );
        $this->assertSame(['flash.health_check_queued'], $session->getFlashBag()->get('success'));
        $this->assertSame('/management', $response->getTargetUrl());
    }

    // A running check is not queued over, as it would double load on the sites and guards impatient double-clicks
    public function testRunQueuesNothingWhileTheSameAdministratorHasARunGoing(): void
    {
        $healthCheckRunner = $this->createStub(HealthCheckRunner::class);
        $healthCheckRunner->method('getKinds')->willReturn(['pagespeed', 'w3c']);

        $messageBus = $this->createMock(MessageBusInterface::class);
        $messageBus->expects($this->never())->method('dispatch');

        $healthCheckRunProgress = $this->createMock(HealthCheckRunProgress::class);
        $healthCheckRunProgress->method('isRunning')->willReturn(true);
        $healthCheckRunProgress->expects($this->never())->method('start');

        $controller = new HealthCheckController(
            $this->createStub(HealthCheckResultRepository::class),
            $healthCheckRunner,
            $this->createAlertBuilder(),
            $this->createAdviceBuilder(),
            $this->createReportBuilder(),
            $this->createTableExporter(),
            $this->createTrendChartBuilder(),
            $this->createConfigService(),
            $this->createTranslator(),
            $messageBus,
            $healthCheckRunProgress,
            $this->createManager(),
        );
        [$requestStack, $session] = $this->createRequestStackWithSession();
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(true),
            'security.csrf.token_manager' => $this->createCsrfTokenManager(true),
            'router' => $this->createRouter(),
            'request_stack' => $requestStack,
        ]));

        $response = $controller->run(new Request([], ['_token' => 'valid-token']));

        $this->assertSame(['flash.health_check_already_running'], $session->getFlashBag()->get('warning'));
        $this->assertSame('/management', $response->getTargetUrl());
    }

    // Started before the first dispatch, else sync or listening async transports record results the run would never count
    public function testRunStartsFollowingTheRunBeforeQueueingTheFirstJob(): void
    {
        $healthCheckRunner = $this->createStub(HealthCheckRunner::class);
        $healthCheckRunner->method('getKinds')->willReturn(['pagespeed', 'w3c']);

        $calls = [];
        $messageBus = $this->createStub(MessageBusInterface::class);
        $messageBus->method('dispatch')->willReturnCallback(static function (object $message) use (&$calls): Envelope {
            $calls[] = 'dispatch';

            return new Envelope($message);
        });

        $healthCheckRunProgress = $this->createStub(HealthCheckRunProgress::class);
        $healthCheckRunProgress->method('start')->willReturnCallback(static function () use (&$calls): void {
            $calls[] = 'start';
        });

        $controller = new HealthCheckController(
            $this->createStub(HealthCheckResultRepository::class),
            $healthCheckRunner,
            $this->createAlertBuilder(),
            $this->createAdviceBuilder(),
            $this->createReportBuilder(),
            $this->createTableExporter(),
            $this->createTrendChartBuilder(),
            $this->createConfigService(),
            $this->createTranslator(),
            $messageBus,
            $healthCheckRunProgress,
            $this->createManager(),
        );
        [$requestStack] = $this->createRequestStackWithSession();
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(true),
            'security.csrf.token_manager' => $this->createCsrfTokenManager(true),
            'router' => $this->createRouter(),
            'request_stack' => $requestStack,
        ]));

        $controller->run(new Request([], ['_token' => 'valid-token']));

        $this->assertSame(['start', 'dispatch', 'dispatch'], $calls);
    }

    public function testRunAddsAnErrorFlashAndQueuesNothingWhenCsrfTokenIsInvalid(): void
    {
        $healthCheckRunner = $this->createMock(HealthCheckRunner::class);
        $healthCheckRunner->expects($this->never())->method('run');

        $messageBus = $this->createMock(MessageBusInterface::class);
        $messageBus->expects($this->never())->method('dispatch');

        // Nothing was queued, so there's nothing to follow: a progress banner here would wait on jobs that never existed
        $healthCheckRunProgress = $this->createMock(HealthCheckRunProgress::class);
        $healthCheckRunProgress->expects($this->never())->method('start');

        $controller = new HealthCheckController(
            $this->createStub(HealthCheckResultRepository::class),
            $healthCheckRunner,
            $this->createAlertBuilder(),
            $this->createAdviceBuilder(),
            $this->createReportBuilder(),
            $this->createTableExporter(),
            $this->createTrendChartBuilder(),
            $this->createConfigService(),
            $this->createTranslator(),
            $messageBus,
            $healthCheckRunProgress,
            $this->createManager(),
        );
        [$requestStack, $session] = $this->createRequestStackWithSession();
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(true),
            'security.csrf.token_manager' => $this->createCsrfTokenManager(false),
            'router' => $this->createRouter(),
            'request_stack' => $requestStack,
        ]));

        $response = $controller->run(new Request([], ['_token' => 'invalid-token']));

        $this->assertSame(['flash.health_check_run_invalid_token'], $session->getFlashBag()->get('danger'));
        $this->assertSame('/management', $response->getTargetUrl());
    }

    public function testRunDeniesAccessWhenNotGranted(): void
    {
        $this->expectException(AccessDeniedException::class);

        $controller = new HealthCheckController(
            $this->createStub(HealthCheckResultRepository::class),
            $this->createStub(HealthCheckRunner::class),
            $this->createAlertBuilder(),
            $this->createAdviceBuilder(),
            $this->createReportBuilder(),
            $this->createTableExporter(),
            $this->createTrendChartBuilder(),
            $this->createConfigService(),
            $this->createTranslator(),
            $this->createMessageBus(),
            $this->createRunProgress(),
            $this->createManager(),
        );
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(false),
        ]));

        $controller->run(new Request([], ['_token' => 'valid-token']));
    }

    public function testProgressReturnsThePolledRunAsJson(): void
    {
        $controller = new HealthCheckController(
            $this->createStub(HealthCheckResultRepository::class),
            $this->createStub(HealthCheckRunner::class),
            $this->createAlertBuilder(),
            $this->createAdviceBuilder(),
            $this->createReportBuilder(),
            $this->createTableExporter(),
            $this->createTrendChartBuilder(),
            $this->createConfigService(),
            $this->createTranslator(),
            $this->createMessageBus(),
            $this->createRunProgress(['done' => 3, 'total' => 12, 'finished' => false, 'timedOut' => false]),
            $this->createManager(),
        );
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(true),
        ]));

        $this->assertSame(
            '{"done":3,"total":12,"finished":false,"timedOut":false}',
            $controller->progress()->getContent(),
        );
    }

    // Nothing being followed reads as a finished run, so the banner stops polling instead of waiting on a run nobody started
    public function testProgressReturnsAFinishedRunWhenThereIsNothingToFollow(): void
    {
        $controller = new HealthCheckController(
            $this->createStub(HealthCheckResultRepository::class),
            $this->createStub(HealthCheckRunner::class),
            $this->createAlertBuilder(),
            $this->createAdviceBuilder(),
            $this->createReportBuilder(),
            $this->createTableExporter(),
            $this->createTrendChartBuilder(),
            $this->createConfigService(),
            $this->createTranslator(),
            $this->createMessageBus(),
            $this->createRunProgress(),
            $this->createManager(),
        );
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(true),
        ]));

        $this->assertSame(
            '{"done":0,"total":0,"finished":true,"timedOut":false}',
            $controller->progress()->getContent(),
        );
    }

    public function testProgressDeniesAccessWhenNotGranted(): void
    {
        $this->expectException(AccessDeniedException::class);

        $controller = new HealthCheckController(
            $this->createStub(HealthCheckResultRepository::class),
            $this->createStub(HealthCheckRunner::class),
            $this->createAlertBuilder(),
            $this->createAdviceBuilder(),
            $this->createReportBuilder(),
            $this->createTableExporter(),
            $this->createTrendChartBuilder(),
            $this->createConfigService(),
            $this->createTranslator(),
            $this->createMessageBus(),
            $this->createRunProgress(),
            $this->createManager(),
        );
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(false),
        ]));

        $controller->progress();
    }

    public function testExportCsvMapsResultsAndDelegatesToTheTableExporter(): void
    {
        $result = new HealthCheckResult()
            ->setKind('pagespeed')
            ->setUrl('https://example.com/')
            ->setLabel('Home')
            ->setStatus(HealthCheckResult::STATUS_OK)
            ->setSummary('Perf 95')
            ->setCheckedAt(new \DateTime('2026-07-24 10:00:00'));

        $healthCheckResultRepository = $this->createStub(HealthCheckResultRepository::class);
        $healthCheckResultRepository->method('findLatestPerUrlAndKind')->willReturn([$result]);

        $expectedResponse = new Response('csv-content');
        $tableExporter = $this->createMock(TableExporter::class);
        $tableExporter->expects($this->once())
            ->method('export')
            ->with(ExportFormat::Csv, 'health_check', [[
                'kind' => 'pagespeed',
                'url' => 'https://example.com/',
                'label' => 'Home',
                'status' => HealthCheckResult::STATUS_OK,
                'summary' => 'Perf 95',
                'checkedAt' => '2026-07-24 10:00:00',
                'acknowledgedAt' => '',
            ]])
            ->willReturn($expectedResponse);

        $controller = new HealthCheckController(
            $healthCheckResultRepository,
            $this->createStub(HealthCheckRunner::class),
            $this->createAlertBuilder(),
            $this->createAdviceBuilder(),
            $this->createReportBuilder(),
            $tableExporter,
            $this->createTrendChartBuilder(),
            $this->createConfigService(),
            $this->createTranslator(),
            $this->createMessageBus(),
            $this->createRunProgress(),
            $this->createManager(),
        );
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(true),
        ]));

        $this->assertSame($expectedResponse, $controller->exportCsv());
    }

    public function testExportCsvDeniesAccessWhenNotGranted(): void
    {
        $this->expectException(AccessDeniedException::class);

        $controller = new HealthCheckController(
            $this->createStub(HealthCheckResultRepository::class),
            $this->createStub(HealthCheckRunner::class),
            $this->createAlertBuilder(),
            $this->createAdviceBuilder(),
            $this->createReportBuilder(),
            $this->createTableExporter(),
            $this->createTrendChartBuilder(),
            $this->createConfigService(),
            $this->createTranslator(),
            $this->createMessageBus(),
            $this->createRunProgress(),
            $this->createManager(),
        );
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(false),
        ]));

        $controller->exportCsv();
    }

    // The report is handed over rather than read on screen: whoever fixes the site gets a file to attach, not a json tab to copy out of
    public function testReportDownloadsTheBuiltReportAsJson(): void
    {
        $controller = new HealthCheckController(
            $this->createStub(HealthCheckResultRepository::class),
            $this->createStub(HealthCheckRunner::class),
            $this->createAlertBuilder(),
            $this->createAdviceBuilder(),
            $this->createReportBuilder(['site' => 'https://example.com', 'results' => [['kind' => 'w3c-css']]]),
            $this->createTableExporter(),
            $this->createTrendChartBuilder(),
            $this->createConfigService(),
            $this->createTranslator(),
            $this->createMessageBus(),
            $this->createRunProgress(),
            $this->createManager(),
        );
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(true),
        ]));

        $response = $controller->report();

        $this->assertJsonStringEqualsJsonString('{"site":"https://example.com","results":[{"kind":"w3c-css"}]}', (string) $response->getContent());
        $this->assertStringStartsWith('attachment; filename="health_check_report_', (string) $response->headers->get('Content-Disposition'));
        // The site's own state, never a shared cache's to hold
        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
    }

    public function testReportDeniesAccessWhenNotGranted(): void
    {
        $this->expectException(AccessDeniedException::class);

        $controller = new HealthCheckController(
            $this->createStub(HealthCheckResultRepository::class),
            $this->createStub(HealthCheckRunner::class),
            $this->createAlertBuilder(),
            $this->createAdviceBuilder(),
            $this->createReportBuilder(),
            $this->createTableExporter(),
            $this->createTrendChartBuilder(),
            $this->createConfigService(),
            $this->createTranslator(),
            $this->createMessageBus(),
            $this->createRunProgress(),
            $this->createManager(),
        );
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker(false),
        ]));

        $controller->report();
    }

    // What an admin who just fixed something has instead of re-running the whole check
    public function testAcknowledgeStampsTheRowAndFlushes(): void
    {
        $result = new HealthCheckResult()->setKind('book-links')->setUrl('https://example.com/')->setStatus(HealthCheckResult::STATUS_ERROR)->setSummary('broken')->setCheckedAt(new \DateTime('2026-07-24 10:00:00'));

        $healthCheckResultRepository = $this->createStub(HealthCheckResultRepository::class);
        $healthCheckResultRepository->method('find')->willReturn($result);

        $manager = $this->createMock(EntityManagerInterface::class);
        $manager->expects($this->once())->method('flush');

        $response = $this->acknowledgeThrough($healthCheckResultRepository, $manager, true, new Request([], ['_token' => 'valid-token']));

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame(['acknowledged' => true], json_decode($response->getContent(), true));
        $this->assertTrue($result->isAcknowledged());
    }

    // Toggles rather than sets: an acknowledgement clicked by mistake is otherwise unrecoverable from the screen it was made on
    public function testAcknowledgeClearsTheStampOnAnAlreadyAcknowledgedRow(): void
    {
        $result = new HealthCheckResult()->setKind('book-links')->setUrl('https://example.com/')->setStatus(HealthCheckResult::STATUS_ERROR)->setSummary('broken')->setCheckedAt(new \DateTime('2026-07-24 10:00:00'))->setAcknowledgedAt(new \DateTime('2026-07-25 09:00:00'));

        $healthCheckResultRepository = $this->createStub(HealthCheckResultRepository::class);
        $healthCheckResultRepository->method('find')->willReturn($result);

        $response = $this->acknowledgeThrough($healthCheckResultRepository, $this->createManager(), true, new Request([], ['_token' => 'valid-token']));

        $this->assertSame(['acknowledged' => false], json_decode($response->getContent(), true));
        $this->assertFalse($result->isAcknowledged());
    }

    // The token travels as a header, the button sending a fetch rather than submitting a form
    public function testAcknowledgeReadsTheTokenFromTheRequestHeader(): void
    {
        $result = new HealthCheckResult()->setKind('book-links')->setUrl('https://example.com/')->setStatus(HealthCheckResult::STATUS_ERROR)->setSummary('broken')->setCheckedAt(new \DateTime('2026-07-24 10:00:00'));

        $healthCheckResultRepository = $this->createStub(HealthCheckResultRepository::class);
        $healthCheckResultRepository->method('find')->willReturn($result);

        $request = new Request();
        $request->headers->set('X-CSRF-Token', 'valid-token');

        $response = $this->acknowledgeThrough($healthCheckResultRepository, $this->createManager(), true, $request);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertTrue($result->isAcknowledged());
    }

    public function testAcknowledgeRejectsAnInvalidToken(): void
    {
        $result = new HealthCheckResult()->setKind('book-links')->setUrl('https://example.com/')->setStatus(HealthCheckResult::STATUS_ERROR)->setSummary('broken')->setCheckedAt(new \DateTime('2026-07-24 10:00:00'));

        $healthCheckResultRepository = $this->createStub(HealthCheckResultRepository::class);
        $healthCheckResultRepository->method('find')->willReturn($result);

        $manager = $this->createMock(EntityManagerInterface::class);
        $manager->expects($this->never())->method('flush');

        $response = $this->acknowledgeThrough($healthCheckResultRepository, $manager, false, new Request([], ['_token' => 'wrong-token']));

        $this->assertSame(Response::HTTP_BAD_REQUEST, $response->getStatusCode());
        $this->assertFalse($result->isAcknowledged());
    }

    public function testAcknowledgeAnswers404WhenTheRowIsGone(): void
    {
        $healthCheckResultRepository = $this->createStub(HealthCheckResultRepository::class);
        $healthCheckResultRepository->method('find')->willReturn(null);

        $response = $this->acknowledgeThrough($healthCheckResultRepository, $this->createManager(), true, new Request([], ['_token' => 'valid-token']));

        $this->assertSame(Response::HTTP_NOT_FOUND, $response->getStatusCode());
    }

    public function testAcknowledgeDeniesAccessWhenNotGranted(): void
    {
        $this->expectException(AccessDeniedException::class);

        $this->acknowledgeThrough($this->createStub(HealthCheckResultRepository::class), $this->createManager(), true, new Request(), false);
    }

    private function acknowledgeThrough(HealthCheckResultRepository $healthCheckResultRepository, EntityManagerInterface $manager, bool $validToken, Request $request, bool $granted = true): Response
    {
        $controller = new HealthCheckController(
            $healthCheckResultRepository,
            $this->createStub(HealthCheckRunner::class),
            $this->createAlertBuilder(),
            $this->createAdviceBuilder(),
            $this->createReportBuilder(),
            $this->createTableExporter(),
            $this->createTrendChartBuilder(),
            $this->createConfigService(),
            $this->createTranslator(),
            $this->createMessageBus(),
            $this->createRunProgress(),
            $manager,
        );
        $controller->setContainer($this->createContainer([
            'security.authorization_checker' => $this->createAuthorizationChecker($granted),
            'security.csrf.token_manager' => $this->createCsrfTokenManager($validToken),
        ]));

        return $controller->acknowledge($request, 12);
    }
}
