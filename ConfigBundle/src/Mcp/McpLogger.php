<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Mcp;

use Mcp\Server\Exception\NotFoundExceptionInterface;
use Psr\Log\AbstractLogger;
use Psr\Log\LoggerInterface;
use Psr\Log\LogLevel;

// The site's logger as the MCP SDK sees it: a tool, prompt or resource an agent made up is the agent's mistake, a warning rather than the error that alerts the site
class McpLogger extends AbstractLogger
{
    public function __construct(private readonly LoggerInterface $logger)
    {
    }

    // Hands the record over, an unknown tool, prompt or resource lowered to a warning
    /**
     * @param array<string, mixed> $context
     */
    public function log($level, string | \Stringable $message, array $context = []): void
    {
        $this->logger->log(($context['exception'] ?? null) instanceof NotFoundExceptionInterface ? LogLevel::WARNING : $level, $message, $context);
    }
}
