<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Management;

// Records the last successful offsite transfer, by push or --ack pull, read back into the backup row
class OffsiteState
{
    public const FILE = 'var/backup/.offsite.json';

    public function read(string $projectDir): ?array
    {
        $file = $projectDir . '/' . self::FILE;
        if (!is_file($file)) {
            return null;
        }

        $state = json_decode((string) file_get_contents($file), true);

        return is_array($state) ? $state : null;
    }

    // Only success moves the date forward, merging so the mirror and archives streams do not overwrite each other
    public function recordSuccess(string $projectDir, array $details = []): void
    {
        $previous = $this->read($projectDir) ?? [];
        $failedWhat = $previous['failedWhat'] ?? null;
        $keepFailure = $this->keepsFailure($previous, $details);

        $this->write($projectDir, array_merge($previous, $details, [
            'at' => new \DateTimeImmutable()->format(\DateTimeInterface::ATOM),
            'status' => $keepFailure ? 'failed' : 'ok',
            'lastError' => $keepFailure ? ($previous['lastError'] ?? null) : null,
            'failedWhat' => $keepFailure ? $failedWhat : null,
        ]));
    }

    // A success clears only its own stream's failure, unnamed failures clearing on any success
    private function keepsFailure(array $previous, array $details): bool
    {
        $failedWhat = $previous['failedWhat'] ?? null;

        return 'failed' === ($previous['status'] ?? null)
            && null !== $failedWhat
            && $failedWhat !== ($details['what'] ?? null);
    }

    // Keeps the previous success's timestamp untouched, so the staleness the dashboard reads keeps growing while the failure is named alongside it
    public function recordFailure(string $projectDir, string $error, ?string $what = null): void
    {
        $previous = $this->read($projectDir) ?? [];

        $this->write($projectDir, array_merge($previous, [
            'status' => 'failed',
            'lastError' => $error,
            'failedWhat' => $what,
            'lastAttemptAt' => new \DateTimeImmutable()->format(\DateTimeInterface::ATOM),
        ]));
    }

    // Hours since last successful transfer, null when nothing ever left the server
    public function hoursSince(string $projectDir): ?float
    {
        $state = $this->read($projectDir);
        if (null === $state || empty($state['at'])) {
            return null;
        }

        $at = \DateTimeImmutable::createFromFormat(\DateTimeInterface::ATOM, $state['at']);

        return false === $at ? null : (time() - $at->getTimestamp()) / 3600;
    }

    private function write(string $projectDir, array $state): void
    {
        $file = $projectDir . '/' . self::FILE;
        $folder = \dirname($file);
        if (!is_dir($folder)) {
            mkdir($folder, 0755, true);
        }

        file_put_contents($file, json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }
}
