<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Contract;

// Answers free-text questions about blocks via a configured HTTP endpoint ("ui-ai-assistant-dashboard-endpoint"), empty by default; overridable
interface AiAssistantClientInterface
{
    // Whether ask() can actually answer right now - fully configured, not just switched on.
    public function isEnabled(): bool;

    // Null when disabled; "sources" are {label, url} or {label, project} pairs, the latter a button starting a guided project; null $locale lets the backend
    /** @return array{answer: string, sources: array{label: string, url: string, project?: string}[]}|null */
    public function ask(string $question, ?string $locale = null): ?array;
}
