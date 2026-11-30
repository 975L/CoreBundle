<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Controller;

use c975L\ConfigBundle\Mcp\McpServer;
use c975L\ConfigBundle\Service\AgentTokenManager;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\RateLimiter\RateLimit;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;

// The site's MCP endpoint, closed until "mcp-enabled" is checked, answering an agent token as a Bearer with the rights of its account
class McpController
{
    public const string PATH = '/api/mcp';

    public function __construct(
        private readonly ConfigServiceInterface $configService,
        private readonly AgentTokenManager $agentTokenManager,
        private readonly McpServer $mcpServer,
        private readonly Security $security,
        private readonly RateLimiterFactoryInterface $mcpLimiter,
    ) {
    }

    // One MCP request handed to the server for the token it carries, refused without a valid one
    #[Route(self::PATH, name: 'config_mcp', methods: ['GET', 'POST', 'DELETE', 'OPTIONS'])]
    public function __invoke(Request $request): Response
    {
        if (!(bool) $this->configService->get('mcp-enabled')) {
            throw new NotFoundHttpException();
        }
        $agentToken = $this->agentTokenManager->fromHeader($request->headers->get('Authorization'));
        if (null === $agentToken) {
            return new JsonResponse(['error' => 'Unknown agent token.'], Response::HTTP_UNAUTHORIZED, ['WWW-Authenticate' => 'Bearer']);
        }

        // Without the "mcp" firewall of the README the tools would run with no account, every is_granted answering for a visitor and no write logged
        if ($this->security->getUser()?->getUserIdentifier() !== $agentToken->getUser()?->getUserIdentifier()) {
            return new JsonResponse(['error' => 'The agent token\'s account is not signed in: declare the "mcp" firewall (see ConfigBundle\'s README).'], Response::HTTP_FORBIDDEN);
        }

        // Counted per account, whatever its tokens: the front limiter leaves the endpoint out, a runaway agent stopped here
        $limit = $this->mcpLimiter->create((string) $agentToken->getUser()?->getUserIdentifier())->consume();
        if (!$limit->isAccepted()) {
            return new JsonResponse(['error' => 'Too many requests for this account: wait before the next one.'], Response::HTTP_TOO_MANY_REQUESTS, ['Retry-After' => (string) max(1, $limit->getRetryAfter()->getTimestamp() - time())] + $this->rateLimitHeaders($limit));
        }

        $response = $this->mcpServer->handle($request, $agentToken);
        $response->headers->add($this->rateLimitHeaders($limit));

        return $response;
    }

    // The account's budget told on every answer, so an agent paces itself before meeting a 429; none under "no_limit", whose ceiling means nothing
    /** @return array<string, string> */
    private function rateLimitHeaders(RateLimit $limit): array
    {
        if (\PHP_INT_MAX === $limit->getLimit()) {
            return [];
        }

        return array_filter([
            'X-RateLimit-Limit' => (string) $limit->getLimit(),
            'X-RateLimit-Remaining' => (string) $limit->getRemainingTokens(),
            'X-RateLimit-Reset' => $limit->getResetAt()?->format('U'),
        ], static fn (?string $value): bool => null !== $value);
    }
}
