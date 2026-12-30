<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Management;

use c975L\ConfigBundle\Repository\HealthCheckResultRepository;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

// Tracks a queued run from the result rows, the only thing web and worker share, per admin session
class HealthCheckRunProgress
{
    // Session key holding the run being followed, dropped as soon as it's over
    private const string SESSION_KEY = 'c975l_health_check_run';

    // Gives up after this delay, since a provider with no rows would leave the page polling forever
    public const TIMEOUT = 900;

    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly HealthCheckResultRepository $healthCheckResultRepository,
    ) {
    }

    // Starts following a run of the given kinds, from now on - anything they recorded before this moment belongs to a previous run and must not count towards this one
    public function start(array $kinds): void
    {
        $this->session()?->set(self::SESSION_KEY, ['startedAt' => time(), 'kinds' => array_values($kinds)]);
    }

    // Progress of the followed run or null, cleared once over so the final reload has no banner
    public function poll(): ?array
    {
        $run = $this->session()?->get(self::SESSION_KEY);
        if (!\is_array($run)) {
            return null;
        }

        $done = array_intersect(
            $this->healthCheckResultRepository->findKindsCheckedSince(new \DateTimeImmutable()->setTimestamp($run['startedAt'])),
            $run['kinds'],
        );

        $timedOut = time() - $run['startedAt'] >= self::TIMEOUT && \count($done) < \count($run['kinds']);
        $finished = \count($done) >= \count($run['kinds']) || $timedOut;

        if ($finished) {
            $this->clear();
        }

        return ['done' => \count($done), 'total' => \count($run['kinds']), 'finished' => $finished, 'timedOut' => $timedOut];
    }

    // Whether a run is in flight, dropping finished or timed-out ones through poll()
    public function isRunning(): bool
    {
        $run = $this->poll();

        return null !== $run && false === $run['finished'];
    }

    public function clear(): void
    {
        $this->session()?->remove(self::SESSION_KEY);
    }

    // Null rather than RequestStack::getSession()'s exception: a console command asking a provider for its rows has no session, and a run nobody is watching is not an error
    private function session(): ?SessionInterface
    {
        $request = $this->requestStack->getCurrentRequest();

        return $request?->hasSession() ? $request->getSession() : null;
    }
}
