<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\EventSubscriber;

use c975L\ConfigBundle\Entity\Redirect;
use c975L\ConfigBundle\Repository\RedirectRepository;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Exception\GoneHttpException;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\Cache\TagAwareCacheInterface;

class RedirectSubscriber
{
    // Runs before RouterListener (32); a listener that must run before this one declares PRIORITY + 1
    public const int PRIORITY = 33;

    // The tag the rows are cached under, emptied by CacheTagListener when one is written or removed
    public const string CACHE_TAG = 'config_redirects';

    // Skips "_" framework path segments on the requested path, so "/fr/*" rows do not swallow localized endpoints
    private const string INTERNAL_PATH_PATTERN = '#/_[^/]#';

    public function __construct(
        private readonly RedirectRepository $redirectRepository,
        private readonly TagAwareCacheInterface $cache,
    ) {
    }

    // Answers a matching row with its redirect, or a 410 when the row says gone
    #[AsEventListener(event: KernelEvents::REQUEST, priority: self::PRIORITY)]
    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $path = $event->getRequest()->getPathInfo();
        if ('/' === $path || $this->isStaticAsset($path) || 1 === preg_match(self::INTERNAL_PATH_PATTERN, $path)) {
            return;
        }

        $redirect = $this->resolve($path);

        // Tries without the trailing slash only when nothing matched, so both forms need one row
        if (null === $redirect && '/' !== $path && str_ends_with($path, '/')) {
            $redirect = $this->resolve(rtrim($path, '/'));
        }

        if (null === $redirect) {
            return;
        }

        // Left to the exception listener like any other http exception, so the app's own error page renders it - there is no url to send anyone to, which is the whole point of the row
        if ($redirect->isGone()) {
            throw new GoneHttpException();
        }

        // An empty destination written around the validator is skipped, else a TypeError before routing means a 500
        $toUrl = (string) $redirect->getToUrl();
        if ('' === $toUrl) {
            return;
        }

        $toUrl = $this->applyTail($path, (string) $redirect->getFromPath(), $toUrl);

        $status = $redirect->isPermanent() ? 301 : 302;
        $event->setResponse(new RedirectResponse($toUrl, $status));
    }

    // Missing files get no query, sparing a database connection per missing asset, uploads under "/medias" excepted
    private function isStaticAsset(string $path): bool
    {
        return 1 === preg_match(Redirect::STATIC_PATH_PATTERN, $path);
    }

    // A "*" on both sides carries the path tail over, without it the whole tree goes to one url
    private function applyTail(string $path, string $fromPath, string $toUrl): string
    {
        if (!str_ends_with($fromPath, '*') || !str_ends_with($toUrl, '*')) {
            return $toUrl;
        }

        // A literal "/character/*" request keeps its star, so the row can be checked as written
        $target = rtrim($toUrl, '*') . substr($path, \strlen(rtrim($fromPath, '*')));

        // Sanitizes the visitor's tail so "//example.com" or backslashes cannot redirect off-site
        return 1 === preg_match('#^[/\\\\]#', $target) ? '/' . ltrim($target, '/\\') : $target;
    }

    // Exact fromPath wins over prefixes, then the longest prefix, so one URL can keep its own answer
    private function resolve(string $path): ?Redirect
    {
        $prefixMatch = null;
        $prefixMatchLength = -1;

        foreach ($this->rows() as $redirect) {
            $fromPath = (string) $redirect->getFromPath();

            if (0 === strcasecmp($fromPath, $path)) {
                return $redirect;
            }

            // Only a row ending on "*" covers what sits below it, the others naming one url alone
            if (!str_ends_with($fromPath, '*')) {
                continue;
            }

            $prefix = rtrim($fromPath, '*');
            if (str_starts_with($path, $prefix) && \strlen($prefix) > $prefixMatchLength) {
                $prefixMatch = $redirect;
                $prefixMatchLength = \strlen($prefix);
            }
        }

        return $prefixMatch;
    }

    // Every row, read through the cache: this runs on every request of the site and the table holds tens of rows, not thousands. Cached whole, a Redirect carrying no relation to come back detached
    /** @return list<Redirect> */
    private function rows(): array
    {
        return $this->cache->get('config_redirect_rows', function (ItemInterface $item): array {
            $item->expiresAfter(null);
            $item->tag([self::CACHE_TAG]);

            return $this->redirectRepository->findAll();
        });
    }
}
