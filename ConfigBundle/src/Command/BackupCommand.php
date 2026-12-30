<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Command;

use c975L\ConfigBundle\Management\BackupPath;
use c975L\ConfigBundle\Management\BackupPathCollector;
use c975L\ConfigBundle\Management\BackupResultRecorder;
use c975L\ConfigBundle\Management\BackupRetentionPurger;
use c975L\ConfigBundle\Management\ByteFormatter;
use c975L\ConfigBundle\Management\FileCounter;
use c975L\ConfigBundle\Management\OffsiteState;
use c975L\ConfigBundle\Management\OffsiteSynchronizer;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ConfigBundle\Service\MySqlOptionsFile;
use c975L\UiBundle\Model\EmailSendRequest;
use c975L\UiBundle\Service\EmailService;
use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Process\Process;

// Backs up what git cannot restore: the database and the folders in "archive" mode, sent offsite, with an e-mail summary on --report
/**
 * @author Laurent Marquet <laurent.marquet@laposte.net>
 * @copyright 2026 975L <contact@975l.com>
 */
#[AsCommand(
    name: 'c975l:config:backup',
    description: 'Backs up the database and the declared files',
    aliases: ['c975l:site:backup']
)]
class BackupCommand extends Command
{
    private const int DEFAULT_RETENTION_DAYS = 15;
    private const int DEFAULT_OFFSITE_MAX_AGE_HOURS = 30;

    // Caps a failed mirror message, rclone naming every file, the full text staying in var/backup/.offsite.json
    private const int OFFSITE_ERROR_LENGTH = 200;

    // Allowlisted database name so a bad back office value cannot close the INFORMATION_SCHEMA string literal
    private const string DATABASE_PATTERN = '/^[A-Za-z0-9_$-]+$/';

    private string $projectDir;
    private string $credentialsFile; // path to the runtime-generated temp file
    private string $database;
    private string $siteDomain;
    private string $mailto;
    private \DateTimeImmutable $startedAt;
    private string $backupFolder;
    private string $finalFolder;
    private string $report = '';
    private array $errors = [];
    private array $warnings = [];
    private array $archives = [];
    private array $tables = ['expected' => 0, 'dumped' => 0, 'missing' => []];
    private int $sqlBytes = 0;
    private int $filesBytes = 0;
    private int $filesCount = 0;
    private array $mirrorPaths = [];
    private array $offsite = ['status' => 'none', 'hours' => null, 'target' => '', 'mirrorError' => null];
    private int $durationSeconds = 0;
    private array $retention = [];

    public function __construct(
        private readonly ParameterBagInterface $parameterBag,
        private readonly ConfigServiceInterface $configService,
        private readonly EmailService $emailService,
        private readonly Connection $connection,
        private readonly BackupRetentionPurger $retentionPurger,
        private readonly BackupResultRecorder $resultRecorder,
        private readonly BackupPathCollector $pathCollector,
        private readonly OffsiteSynchronizer $offsiteSynchronizer,
        private readonly OffsiteState $offsiteState,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('report', null, InputOption::VALUE_NONE, 'Send a summary email after the backup');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $sendReport = $input->getOption('report');

        $this->projectDir = $this->parameterBag->get('kernel.project_dir');
        $this->database = (string) $this->configService->get('site-backup-database');
        $this->siteDomain = parse_url((string) $this->configService->get('site-url'), PHP_URL_HOST) ?? '';
        $this->mailto = (string) $this->configService->get('site-backup-mailto');

        if (empty($this->database)) {
            $io->error('site-backup-database is not configured in ConfigBundle.');

            return Command::FAILURE;
        }

        $this->startedAt = new \DateTimeImmutable();
        $this->backupFolder = $this->projectDir . '/var/backup';
        $this->finalFolder = sprintf(
            '%s/%s/%s/%s',
            $this->backupFolder,
            $this->startedAt->format('Y'),
            $this->startedAt->format('Y-m'),
            $this->startedAt->format('Y-m-d')
        );
        if (!is_dir($this->finalFolder)) {
            mkdir($this->finalFolder, 0700, true);
        }

        // Closed to the server's other accounts, the folders of earlier runs included: a dump holds every row, and an archive the secrets
        chmod($this->backupFolder, 0700);

        $this->backupAll();

        // A long mysqldump may outlast wait_timeout, so the connection is forced back up first
        $this->connection->close();

        $this->recordOutcome();

        if (!empty($this->errors)) {
            if (!$this->sendErrorReport()) {
                $io->warning(sprintf('The error report could not be sent: %s', $this->emailService->getLastError() ?? 'unknown error'));
            }
            $io->error('Backup completed with errors.');

            return Command::FAILURE;
        }

        // The backup itself succeeded and says so, but a --report run whose report never left has not done what it was asked to do
        $reportSent = !$sendReport || $this->sendReport();
        if (!$reportSent) {
            $io->warning(sprintf('The report could not be sent: %s', $this->emailService->getLastError() ?? 'unknown error'));
        }

        $io->success('Backup completed.');

        return $reportSent ? Command::SUCCESS : Command::FAILURE;
    }

    // Every step of the backup, a failing database never keeping the files from being saved
    private function backupAll(): void
    {
        $this->backupDatabases();
        $this->backupFiles();
        $this->writeManifest();
        $this->cleanup();
        $this->purgeOldBackups();
        $this->sendArchivesOffsite();
    }

    // Dumps every database, the temporary credentials file removed whatever happens
    private function backupDatabases(): void
    {
        // A refused credential is recorded and mailed like any other failure
        try {
            $this->credentialsFile = MySqlOptionsFile::write($this->configService, 'site_backup_');
        } catch (\InvalidArgumentException $e) {
            $this->errors[] = $e->getMessage();

            return;
        }

        try {
            foreach ($this->databases() as $database) {
                $this->backupMySql($database);
            }
            $this->reportMissingTables();
        } finally {
            unlink($this->credentialsFile);
        }
    }

    // Dumps the site database and related ones with the same account, which must be granted on each
    private function databases(): array
    {
        $extras = array_map(trim(...), explode(',', (string) $this->configService->get('site-backup-extra-databases')));

        return array_values(array_unique(array_filter([$this->database, ...$extras], static fn (string $database): bool => '' !== $database)));
    }

    // One archive per database, its name carrying the database so a restore finds it the way it finds the site's own
    private function backupMySql(string $db): void
    {
        $dateTime = $this->startedAt->format('Y-m-d_-_H-i');

        $this->report .= sprintf("\nMySQL backup for \"%s\": %s\n", $db, $this->startedAt->format('Y-m-d H:i:s'));

        if (1 !== preg_match(self::DATABASE_PATTERN, $db)) {
            $this->errors[] = sprintf('Database name "%s" is not valid, it was not backed up.', $db);
            $this->report .= "- FAILED: invalid database name\n";

            return;
        }

        $tables = $this->getMySqlTableList(
            $db,
            "SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = '{$db}' AND TABLE_TYPE != 'VIEW'"
        );
        $this->tables['expected'] += \count($tables);

        foreach ($tables as $table) {
            $this->dumpTable($db, $table, $this->finalFolder . "/{$db}_-_{$table}.sql");
        }

        $this->sqlBytes += $this->compressSqlFiles("MYSQL_-_{$db}_-_{$dateTime}_-_Tables.sql.tar.bz2");
    }

    private function getMySqlTableList(string $db, string $query): array
    {
        $process = new Process([
            'mysql',
            '--defaults-extra-file=' . $this->credentialsFile,
            '--database=' . $db,
            '--silent', '--raw',
            '--execute=' . $query,
        ]);
        $process->setTimeout(60);
        $process->run();

        if (!$process->isSuccessful()) {
            $this->errors[] = "MySQL table list failed for {$db}: " . $process->getErrorOutput();

            return [];
        }

        return array_values(array_filter(
            array_map(trim(...), explode("\n", $process->getOutput())),
            fn ($t) => $t && 'TABLE_NAME' !== $t
        ));
    }

    private function dumpTable(string $db, string $table, string $outFile): void
    {
        $process = new Process([
            'mysqldump',
            '--defaults-extra-file=' . $this->credentialsFile,
            '--skip-comments', '--compact', '--force', '--lock-tables',
            '--quick', '--single-transaction', '--triggers', '--hex-blob',
            $db, $table,
        ]);
        $process->setTimeout(300);
        $process->run();

        if (!$process->isSuccessful()) {
            $this->errors[] = "mysqldump failed for table {$table}: " . $process->getErrorOutput();
            $this->tables['missing'][] = $table;
            $this->report .= "- {$table} FAILED\n";

            return;
        }

        // Tables are dumped one by one, so restoring a single file in isolation must not fail on FK constraints referencing a table restored later (or not at all)
        file_put_contents($outFile, "SET FOREIGN_KEY_CHECKS=0;\n" . $process->getOutput() . "SET FOREIGN_KEY_CHECKS=1;\n");

        // Reports tables with size only once the file exists, listing before the dump having proved nothing
        ++$this->tables['dumped'];
        $this->report .= sprintf("- %s (%s)\n", $table, $this->formatBytes((int) filesize($outFile)));
    }

    // A table counted but not dumped is an error, not always covered by per-table failures
    private function reportMissingTables(): void
    {
        $missing = $this->tables['expected'] - $this->tables['dumped'];
        if ($missing <= 0) {
            return;
        }

        $this->report .= sprintf("MISSING: %d of %d tables were not dumped\n", $missing, $this->tables['expected']);

        // Reports only the gap per-table failures do not explain, to avoid doubling dashboard counts
        $unexplained = $missing - \count($this->tables['missing']);
        if ($unexplained > 0) {
            $this->errors[] = sprintf('%d of %d tables were not dumped, with no failure reported for them.', $unexplained, $this->tables['expected']);
        }
    }

    private function compressSqlFiles(string $archiveName): int
    {
        $sqlFiles = glob($this->finalFolder . '/*.sql');
        if (empty($sqlFiles)) {
            return 0;
        }

        $process = new Process(array_merge(
            ['nice', 'tar', '--remove-files', '--bzip2', '--create', '--file', $archiveName],
            array_map(basename(...), $sqlFiles)
        ), $this->finalFolder);
        $process->setTimeout(600);
        $process->run();

        if (!$process->isSuccessful()) {
            $this->errors[] = 'SQL tar compression failed: ' . $process->getErrorOutput();

            return 0;
        }

        return $this->verifyArchive($this->finalFolder . '/' . $archiveName);
    }

    // Verifies archive integrity rather than trusting tar's exit code, returning its size to spot empty dumps
    private function verifyArchive(string $path): int
    {
        if (!is_file($path)) {
            $this->errors[] = 'Archive missing after creation: ' . basename($path);

            return 0;
        }

        $process = new Process(['nice', 'bzip2', '--test', $path]);
        $process->setTimeout(600);
        $process->run();

        if (!$process->isSuccessful()) {
            $this->errors[] = 'Archive integrity check failed for ' . basename($path) . ': ' . $process->getErrorOutput();

            return 0;
        }

        $bytes = (int) filesize($path);
        $this->archives[] = ['name' => basename($path), 'bytes' => $bytes];
        $this->report .= sprintf("Archive %s: %s (integrity verified)\n", basename($path), $this->formatBytes($bytes));

        return $bytes;
    }

    // Small untracked files archived with dated history, chiefly .env.local whose APP_SECRET a restore needs
    private function backupFiles(): void
    {
        $this->report .= sprintf("\nFiles backup for \"%s\": %s\n", $this->subjectLabel(), $this->startedAt->format('Y-m-d H:i:s'));

        $paths = $this->pathCollector->getPaths(BackupPath::MODE_ARCHIVE);
        if (empty($paths)) {
            $this->report .= "NO declared file to save\n";

            return;
        }

        foreach ($paths as $path) {
            $this->report .= sprintf("- %s\n", $path);
            $this->filesCount += FileCounter::count($this->projectDir . '/' . $path);
        }

        // -C makes archive paths relative so a restore puts files back instead of extracting into home/
        $archive = sprintf(
            '%s/FILES_-_%s_-_%s.tar.bz2',
            $this->finalFolder,
            $this->subjectLabel(),
            $this->startedAt->format('Y-m-d_-_H-i')
        );

        $process = new Process(array_merge(
            ['nice', 'tar', '--bzip2', '--create', '-C', $this->projectDir, '--file', $archive],
            array_map(static fn (string $path) => './' . $path, $paths)
        ));
        $process->setTimeout(1800);
        $process->run();

        if (!$process->isSuccessful()) {
            $this->errors[] = 'Files tar failed: ' . $process->getErrorOutput();

            return;
        }

        $this->filesBytes = $this->verifyArchive($archive);
    }

    // Publishes mirrored folders so an offsite puller need not know the site layout, new bundles included
    private function writeManifest(): void
    {
        $this->mirrorPaths = $this->pathCollector->getPaths(BackupPath::MODE_MIRROR);

        file_put_contents($this->backupFolder . '/manifest.json', json_encode([
            'site' => $this->subjectLabel(),
            'generatedAt' => $this->startedAt->format(\DateTimeInterface::ATOM),
            // Relative to the project directory, as everything else here is
            'archives' => 'var/backup',
            'mirror' => $this->mirrorPaths,
            // So whoever pulls knows to keep a longer window than the server does, rather than re-downloading what it has just purged here
            'retentionDays' => $this->retentionDays(),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        $this->report .= empty($this->mirrorPaths)
            ? "\nNo folder declared for mirroring\n"
            : sprintf("\nMirrored, not archived (see c975l:config:backup:offsite): %s\n", implode(', ', $this->mirrorPaths));
    }

    // Archives are copied, not synced, so local purging keeps offsite history, or --ack records an outside pull
    private function sendArchivesOffsite(): void
    {
        $this->offsite['target'] = $this->offsiteSynchronizer->getTarget();

        if ($this->offsiteSynchronizer->isConfigured()) {
            $result = $this->offsiteSynchronizer->copy($this->backupFolder, 'backup');

            if ($result['ok']) {
                $this->offsiteState->recordSuccess($this->projectDir, ['what' => 'archives', 'target' => $this->offsite['target']]);
                $this->report .= sprintf("\nArchives sent to %s/backup\n", $this->offsite['target']);
            } else {
                $this->errors[] = 'Sending the archives offsite failed: ' . $result['error'];
                $this->offsiteState->recordFailure($this->projectDir, $result['error'], 'archives');
            }
        }

        // Read back whichever wrote it, this run or the machine that pulls: a backup that ran perfectly and never left the server is not a backup, and until now nothing in the report or on the dashboard said so
        $hours = $this->offsiteState->hoursSince($this->projectDir);
        $maxAge = $this->offsiteMaxAgeHours();
        $state = $this->offsiteState->read($this->projectDir) ?? [];

        // What the last mirror run counted offsite, so mirrored folders are not a silent gap in the row
        $this->offsite['mirrorFiles'] = $state['files'] ?? null;
        $this->offsite['mirrorBytes'] = $state['bytes'] ?? null;
        $this->offsite['hours'] = $hours;
        $this->offsite['status'] = null === $hours ? 'never' : ($hours > $maxAge ? 'stale' : 'ok');

        if ('never' === $this->offsite['status']) {
            $this->warnings[] = 'Nothing has ever left this server: no offsite copy is recorded.';
        } elseif ('stale' === $this->offsite['status']) {
            $this->warnings[] = sprintf('The last offsite copy is %d hours old, past the %d configured.', (int) $hours, $maxAge);
        }

        $this->report .= sprintf(
            "Offsite: %s%s\n",
            $this->offsite['status'],
            null === $hours ? '' : sprintf(' (%d hours ago)', (int) $hours)
        );

        $this->offsiteMirrorFailure($state);
    }

    // Reports mirror failures, previously hidden behind "offsite ok", archive push errors being reported above
    private function offsiteMirrorFailure(array $state): void
    {
        if ('failed' !== ($state['status'] ?? null) || 'mirror' !== ($state['failedWhat'] ?? null)) {
            return;
        }

        $this->offsite['mirrorError'] = $this->shorten((string) ($state['lastError'] ?? ''));
        $this->warnings[] = sprintf('The last offsite mirror failed: %s', $this->offsite['mirrorError']);
        $this->report .= sprintf("Offsite mirror FAILED: %s\n", $this->offsite['mirrorError']);
    }

    // Newlines folded rather than kept: the warning goes on a dashboard row and in an email, both of which read a paragraph of rclone log as one broken line
    private function shorten(string $error): string
    {
        $error = trim(preg_replace('/\s*\R\s*/', ' | ', $error));

        return mb_strlen($error) > self::OFFSITE_ERROR_LENGTH
            ? mb_substr($error, 0, self::OFFSITE_ERROR_LENGTH) . '...'
            : $error;
    }

    private function cleanup(): void
    {
        // Deletes and records too-small archives, silent deletion having hidden empty table dumps
        foreach (new Finder()->files()->in($this->finalFolder)->size('< 50') as $file) {
            $this->warnings[] = sprintf('Discarded empty file %s (%d bytes).', $file->getFilename(), $file->getSize());
            $this->report .= sprintf("DISCARDED empty file: %s (%d bytes)\n", $file->getFilename(), $file->getSize());
            unlink($file->getRealPath());
        }

        $this->deleteEmptyDirectories($this->backupFolder);

        $this->durationSeconds = time() - $this->startedAt->getTimestamp();
        $this->report .= sprintf(
            "\nEnd of backup: %s - Duration: %d minutes and %d seconds\n",
            new \DateTime()->format('Y-m-d H:i:s'),
            intdiv($this->durationSeconds, 60),
            $this->durationSeconds % 60
        );

        if (!empty($this->errors)) {
            $this->report .= "\nERRORS:\n" . implode("\n", $this->errors) . "\n";
        }
    }

    // Archive retention window, an emptied "int" field reading 0 and, like it, keeping everything
    private function retentionDays(): int
    {
        $configured = $this->configService->get('site-backup-retention-days');

        return null === $configured ? self::DEFAULT_RETENTION_DAYS : (int) $configured;
    }

    // Staleness age of the offsite copy, 0 falling back to default since it once never read as stale
    private function offsiteMaxAgeHours(): int
    {
        $configured = (int) $this->configService->get('site-backup-offsite-max-age-hours');

        return $configured > 0 ? $configured : self::DEFAULT_OFFSITE_MAX_AGE_HOURS;
    }

    private function purgeOldBackups(): void
    {
        $days = $this->retentionDays();
        $this->retention = array_merge(['days' => $days], $this->retentionPurger->purge($this->backupFolder, $days));

        $this->report .= sprintf(
            "\nRetention (%d days): %d run(s) deleted, %d run(s) kept on the server%s\n",
            $days,
            $this->retention['deleted'],
            $this->retention['runs'],
            null === $this->retention['oldest'] ? '' : sprintf(', oldest %s', $this->retention['oldest'])
        );
    }

    // The run as a HealthCheckResult row, so the dashboard sees every run and not only the weekly one carrying --report
    private function recordOutcome(): void
    {
        try {
            $this->resultRecorder->record($this->outcome());
        } catch (\Throwable $e) {
            // A backup that ran fine must not be reported as failed because its bookkeeping row couldn't be written - but the failure is worth an error report of its own, the dashboard now being blind
            $this->errors[] = 'Recording the backup result failed: ' . $e->getMessage();
        }
    }

    // What BackupResultRecorder turns into the row's status, summary and details
    private function outcome(): array
    {
        return [
            'url' => (string) ($this->configService->get('site-url') ?: $this->database),
            'database' => $this->database,
            'tables' => $this->tables,
            'sqlBytes' => $this->sqlBytes,
            'filesBytes' => $this->filesBytes,
            'filesCount' => $this->filesCount,
            'mirrorPaths' => $this->mirrorPaths,
            'offsite' => $this->offsite,
            'archives' => $this->archives,
            'durationSeconds' => $this->durationSeconds,
            'retention' => $this->retention,
            'errors' => $this->errors,
            'warnings' => $this->warnings,
        ];
    }

    private function deleteEmptyDirectories(string $path): void
    {
        foreach (glob($path . '/*', GLOB_ONLYDIR) as $dir) {
            $this->deleteEmptyDirectories($dir);
            if (!new \FilesystemIterator($dir)->valid()) {
                rmdir($dir);
            }
        }
    }

    private function formatBytes(int $bytes): string
    {
        return ByteFormatter::format($bytes);
    }

    // Reports return whether sent, since EmailService returns false, an unset mailto being no failure
    private function sendErrorReport(): bool
    {
        if (empty($this->mailto)) {
            return true;
        }

        // An alert is replied to its own sender, not to the site's contact form: left null, replyTo would fall back to the public "email-reply-to" config key
        return $this->emailService->send(new EmailSendRequest(
            subject: '[ERROR] Backup failed - ' . $this->subjectLabel(),
            context: [],
            from: $this->emailFrom(),
            to: $this->mailto,
            replyTo: $this->emailFrom(),
            text: implode("\n", $this->errors) . "\n\nFull report:\n" . $this->report,
        ));
    }

    private function sendReport(): bool
    {
        if (empty($this->mailto)) {
            return true;
        }

        return $this->emailService->send(new EmailSendRequest(
            subject: 'Backup Report - ' . $this->subjectLabel(),
            context: [],
            from: $this->emailFrom(),
            to: $this->mailto,
            replyTo: $this->emailFrom(),
            text: $this->report,
        ));
    }

    // The domain only ever labels the subject and the archives, so an install without site-url falls back to the database name rather than getting no failure report at all
    private function subjectLabel(): string
    {
        return '' !== $this->siteDomain ? $this->siteDomain : $this->database;
    }

    // Falls back to the recipient as sender, since an empty one leaves no From and loses the report
    private function emailFrom(): string
    {
        $from = (string) $this->configService->get('email-from');

        return '' !== $from ? $from : $this->mailto;
    }
}
