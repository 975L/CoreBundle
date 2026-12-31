<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Management;

use c975L\ConfigBundle\Service\ConfigServiceInterface;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

// Sends backups through rclone to a remote, holding no credentials nor binary path, to block code execution via admin
class OffsiteSynchronizer
{
    // rclone remote and optional path, restricted characters so Process reads no option or command
    private const string TARGET_PATTERN = '#^[A-Za-z0-9_-]+:[A-Za-z0-9._/-]*$#';

    public function __construct(
        private readonly ConfigServiceInterface $configService,
        private readonly ParameterBagInterface $parameterBag,
    ) {
    }

    public function getTarget(): string
    {
        return rtrim((string) $this->configService->get('site-backup-offsite-target'), '/');
    }

    public function isConfigured(): bool
    {
        return '' !== $this->getTarget();
    }

    // Says why it can't run rather than failing later with rclone's own wording, the two reasons being a target nobody set and a binary the host doesn't have
    public function getUnavailabilityReason(): ?string
    {
        if (!$this->isConfigured()) {
            return 'site-backup-offsite-target is not configured, nothing is sent offsite from this server.';
        }

        if (1 !== preg_match(self::TARGET_PATTERN, $this->getTarget())) {
            return sprintf('site-backup-offsite-target "%s" is not a valid rclone target (expected "remote:path").', $this->getTarget());
        }

        return null === $this->findRclone() ? 'rclone was not found in the PATH nor in the project\'s bin/ folder.' : null;
    }

    // Archives are copied, never synced, so local purging keeps offsite history
    public function copy(string $localPath, string $remoteSubPath, int $timeout = 1800): array
    {
        return $this->run(['copy', $localPath, $this->remote($remoteSubPath)], $timeout);
    }

    // Mirrored folders are synced, deletions included, versioning left to destination snapshots out of server reach
    public function sync(string $localPath, string $remoteSubPath, int $timeout = 3600): array
    {
        return $this->run(['sync', $localPath, $this->remote($remoteSubPath)], $timeout);
    }

    // Reads back the destination, since rclone exit 0 means accepted, not stored
    public function size(string $remoteSubPath, int $timeout = 600): ?array
    {
        $result = $this->run(['size', '--json', $this->remote($remoteSubPath)], $timeout);
        if (!$result['ok']) {
            return null;
        }

        $size = json_decode($result['output'], true);

        return is_array($size) && isset($size['count'], $size['bytes'])
            ? ['count' => (int) $size['count'], 'bytes' => (int) $size['bytes']]
            : null;
    }

    private function remote(string $subPath): string
    {
        $subPath = trim($subPath, '/');

        return '' === $subPath ? $this->getTarget() : $this->getTarget() . '/' . $subPath;
    }

    // Low concurrency and no buffering so managed host memory caps do not kill rclone, protected for tests
    protected function run(array $arguments, int $timeout): array
    {
        $reason = $this->getUnavailabilityReason();
        if (null !== $reason) {
            return ['ok' => false, 'error' => $reason, 'output' => ''];
        }

        $process = new Process(array_merge(
            [$this->findRclone()],
            $this->configArgument(),
            $arguments,
            ['--transfers', '2', '--checkers', '4', '--buffer-size', '0', '--retries', '3']
        ));
        $process->setTimeout($timeout);
        $process->run();

        return [
            'ok' => $process->isSuccessful(),
            // A killed rclone writes nothing, its exit code (143 on a stopped worker) being all there is to report
            'error' => $process->isSuccessful() ? null : (trim($process->getErrorOutput()) ?: 'unknown error (exit code ' . $process->getExitCode() . ')'),
            'output' => $process->getOutput(),
        ];
    }

    // Project root rclone.conf if present, since HOME may be absent under schedulers, a location not a back office setting
    public function getConfigFile(): ?string
    {
        $file = $this->parameterBag->get('kernel.project_dir') . '/rclone.conf';

        return is_file($file) ? $file : null;
    }

    private function configArgument(): array
    {
        $file = $this->getConfigFile();

        return null === $file ? [] : ['--config', $file];
    }

    // rclone from PATH or project bin/, never a configured path, protected for tests
    protected function findRclone(): ?string
    {
        $local = $this->parameterBag->get('kernel.project_dir') . '/bin/rclone';

        return new ExecutableFinder()->find('rclone', is_executable($local) ? $local : null);
    }
}
