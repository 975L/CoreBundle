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
use c975L\UiBundle\Service\RateLimiterGuard;
use c975L\UiBundle\Service\RatingService;
use c975L\UiBundle\Service\SameOriginRequest;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;

// The only uncached part of the public cached rated page: the visitor's own vote is fetched here
class RatingController extends AbstractController
{
    public function __construct(
        private readonly RatingService $ratingService,
        private readonly RateLimiterGuard $rateLimiterGuard,
        private readonly FavoriteItemRegistry $favoriteItemRegistry,
        private readonly ?RateLimiterFactoryInterface $ratingLimiterFactory = null,
    ) {
    }

    #[Route(
        '/rating/{ownerType}/{ownerId}',
        name: 'ui_rating_vote',
        requirements: [
            'ownerType' => '[a-z][a-z0-9_]{0,49}',
            'ownerId' => '\d+',
        ],
        methods: ['POST']
    )]
    public function vote(string $ownerType, int $ownerId, Request $request): Response
    {
        // Same-origin check, no session token, so no Set-Cookie poisons the shared cache; JSON bodies force CORS preflight
        if (!SameOriginRequest::isSameOriginJson($request)) {
            return new JsonResponse(['error' => 'forbidden'], Response::HTTP_FORBIDDEN);
        }

        // Per caller, a caller with no address sharing one bucket (see RateLimiterGuard::isAcceptedForIp())
        $clientIp = $request->getClientIp();
        if (!$this->rateLimiterGuard->isAcceptedForIp($this->ratingLimiterFactory, $clientIp)) {
            return new JsonResponse(['error' => 'too_many_requests'], Response::HTTP_TOO_MANY_REQUESTS);
        }

        $payload = $request->toArray();
        $value = isset($payload['value']) && is_numeric($payload['value']) ? (int) $payload['value'] : null;
        $token = isset($payload['token']) && \is_string($payload['token']) ? $payload['token'] : null;
        if (null === $value) {
            return new JsonResponse(['error' => 'bad_request'], Response::HTTP_BAD_REQUEST);
        }

        // An anonymous caller that sent no usable token is refused rather than given a key the server made up: a token minted here would count one vote per request, which is no limit at all
        $voter = $this->ratingService->resolveVoter($token);
        if (null === $voter) {
            return new JsonResponse(['error' => 'bad_request'], Response::HTTP_BAD_REQUEST);
        }

        // Nothing public under this id: recorded, the vote would wait on a draft, or fill the table with ids that never existed
        if ($this->favoriteItemRegistry->refuses($ownerType, $ownerId)) {
            return new JsonResponse(['error' => 'not_found'], Response::HTTP_NOT_FOUND);
        }

        // The scale is the site's own setting and is never read from the body: a forged one would store a score above what the site is rated out of, and the public average would then read "7.3/5"
        $response = new JsonResponse($this->ratingService->vote($ownerType, $ownerId, $value, $voter));
        // Says so explicitly: this answer carries one visitor's own vote and must not be kept by any cache between them and the server
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
