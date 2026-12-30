<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Controller;

use c975L\UiBundle\Registry\FavoriteItemRegistry;
use c975L\UiBundle\Service\FavoriteService;
use c975L\UiBundle\Service\PlayService;
use c975L\UiBundle\Service\RateLimiterGuard;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Exception\JsonException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;

// Favorites and plays for the mobile app, as FavoriteController refuses non-browsers; keyed by device token, then account
#[Route('/app/api')]
class AppLibraryController extends AbstractController
{
    private const array OWNER_REQUIREMENTS = ['ownerType' => '[a-z][a-z0-9_]{0,49}', 'ownerId' => '\d+'];

    // How many things one handover names at most
    private const int HANDOVER_MAX = 200;

    public function __construct(
        private readonly FavoriteService $favoriteService,
        private readonly PlayService $playService,
        private readonly FavoriteItemRegistry $favoriteItemRegistry,
        private readonly RateLimiterGuard $rateLimiterGuard,
        private readonly ?RateLimiterFactoryInterface $favoriteLimiterFactory = null,
    ) {
    }

    // Everything this holder saved and played, for a new phone; a connected app merges what it held alone, a device token does not
    #[Route('/library', name: 'ui_app_library', methods: ['POST'])]
    public function library(Request $request): Response
    {
        $holder = $this->holder($request) ?? self::nobody();
        if ($holder instanceof Response) {
            return $holder;
        }

        // Only an account takes a handover in: an app hands over once connected, and a token anyone can make up would write as many rows as it names
        if (1 !== preg_match(FavoriteService::TOKEN_PATTERN, $holder)) {
            $body = self::body($request);
            $this->takeIn($holder, $body['favorites'] ?? null, $body['plays'] ?? null);
        }

        return $this->answer($holder);
    }

    // Puts a thing aside or takes it back out, the app saying which: sent twice, the same order changes nothing, unlike the site's own toggle
    #[Route('/favorite/{ownerType}/{ownerId}', name: 'ui_app_favorite', requirements: self::OWNER_REQUIREMENTS, methods: ['POST'])]
    public function favorite(string $ownerType, int $ownerId, Request $request): Response
    {
        $holder = $this->holder($request) ?? self::nobody();
        if ($holder instanceof Response) {
            return $holder;
        }
        $this->denyUnlessKnown($ownerType, $ownerId);

        $wanted = false !== (self::body($request)['favorited'] ?? true);
        if ($wanted !== \in_array($ownerType . ':' . $ownerId, $this->favoriteService->keys($holder), true)) {
            $this->favoriteService->toggle($ownerType, $ownerId, $holder);
        }

        return $this->answer($holder);
    }

    // Counts one more play on the app's word, without ticket as shipped apps count offline; anonymous listens count only app-wide
    #[Route('/play/{ownerType}/{ownerId}', name: 'ui_app_play', requirements: self::OWNER_REQUIREMENTS, methods: ['POST'])]
    public function play(string $ownerType, int $ownerId, Request $request): Response
    {
        $holder = $this->holder($request);
        if ($holder instanceof Response) {
            return $holder;
        }
        $this->denyUnlessKnown($ownerType, $ownerId);

        $this->playService->recordFromApp($ownerType, $ownerId, $holder);

        return null === $holder ? new Response(null, Response::HTTP_NO_CONTENT) : $this->answer($holder);
    }

    // The caller's storage key, null without account or device token or when rate limited; device data moves to the account
    private function holder(Request $request): string | Response | null
    {
        // Per caller, a caller with no address sharing one bucket, as FavoriteController does
        $clientIp = $request->getClientIp();
        if (!$this->rateLimiterGuard->isAcceptedForIp($this->favoriteLimiterFactory, $clientIp)) {
            return new JsonResponse(['error' => 'too_many_requests'], Response::HTTP_TOO_MANY_REQUESTS);
        }

        $token = self::body($request)['token'] ?? null;
        $token = \is_string($token) ? $token : null;

        $this->favoriteService->merge($token);
        $holder = $this->favoriteService->resolveHolder($token);
        if (null === $holder) {
            return null;
        }

        // Only a token of the shape the favorites accept ever names rows to move
        if (null !== $token && $holder !== $token && 1 === preg_match(FavoriteService::TOKEN_PATTERN, $token)) {
            $this->playService->merge($token, $holder);
        }

        return $holder;
    }

    // Merges app favorites and play counts (at least as many as reported); sending twice changes nothing
    private function takeIn(string $holder, mixed $favorites, mixed $plays): void
    {
        $favorites = \is_array($favorites) ? array_unique(array_filter($favorites, \is_string(...))) : [];
        $plays = \is_array($plays) ? array_filter($plays, \is_int(...)) : [];
        if ([] === $favorites && [] === $plays) {
            return;
        }

        $known = $this->known([...$favorites, ...array_keys($plays)]);

        foreach (array_diff(array_intersect($favorites, $known), $this->favoriteService->keys($holder)) as $key) {
            [$ownerType, $ownerId] = explode(':', $key);
            $this->favoriteService->toggle($ownerType, (int) $ownerId, $holder);
        }

        $this->playService->raise($holder, array_intersect_key($plays, array_flip($known)));
    }

    // Among the keys an app names ("book:12"), those of things this site can show
    /**
     * @param array<int|string> $keys
     *
     * @return list<string>
     */
    private function known(array $keys): array
    {
        $ids = [];
        foreach (\array_slice(array_unique($keys), 0, self::HANDOVER_MAX) as $key) {
            if (\is_string($key) && 1 === preg_match('/^([a-z][a-z0-9_]{0,49}):([1-9]\d{0,8})$/', $key, $matches)) {
                $ids[$matches[1]][] = (int) $matches[2];
            }
        }

        return array_map(
            static fn (array $resolved): string => $resolved['ownerType'] . ':' . $resolved['ownerId'],
            $this->favoriteItemRegistry->resolve($ids)
        );
    }

    // A thing nobody on this site can show is not put aside nor counted: the app is talking of something that is gone, or of nothing
    private function denyUnlessKnown(string $ownerType, int $ownerId): void
    {
        if ([] === $this->favoriteItemRegistry->resolve([$ownerType => [$ownerId]])) {
            throw $this->createNotFoundException();
        }
    }

    // What the app repaints itself from, kept by no cache on the way: one holder's own
    private function answer(string $holder): JsonResponse
    {
        $response = new JsonResponse([
            'favorites' => $this->favoriteService->keys($holder),
            'plays' => (object) $this->playService->counts($holder),
            'connected' => null !== $this->getUser(),
        ]);
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }

    // Neither an account nor a token: there is no list to answer with
    private static function nobody(): JsonResponse
    {
        return new JsonResponse(['error' => 'bad_request'], Response::HTTP_BAD_REQUEST);
    }

    /** @return array<string, mixed> */
    private static function body(Request $request): array
    {
        try {
            return $request->toArray();
        } catch (JsonException) {
            return [];
        }
    }
}
