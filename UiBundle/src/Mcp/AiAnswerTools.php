<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Mcp;

use c975L\ConfigBundle\Mcp\McpGuard;
use c975L\ConfigBundle\Mcp\McpTool;
use c975L\UiBundle\Entity\AiSearchAnswer;
use Doctrine\ORM\EntityManagerInterface;
use Mcp\Server\Exception\ToolCallException;

// The answers the site's AI search kept, as their screen shows them: an editor reads them, an administrator deletes one to have it written again
class AiAnswerTools
{
    // Answers a list gives at most
    private const int LIMIT = 100;

    public function __construct(
        private readonly McpGuard $guard,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    /** @return iterable<McpTool> */
    public function getMcpTools(): iterable
    {
        yield new McpTool('ui_ai_answers', 'AI search answers', 'The answers the site\'s AI search kept, the latest first: question, language, whether an answer was found, the answer, its sources and how many times it was asked.', $this->answers(...));
        yield new McpTool('ui_ai_answer_delete', 'Delete an AI answer', 'For an administrator: deletes a kept answer, the next visitor asking it having it written again.', $this->delete(...), true, true);
    }

    // The kept answers, the latest first
    /** @return list<array<string, mixed>> */
    public function answers(): array
    {
        $this->guard->role('site-role-editor', 'This account may not read the AI search answers.');

        return array_map(static fn (AiSearchAnswer $answer): array => ['id' => $answer->getId(), 'question' => $answer->getQuestion(), 'locale' => $answer->getLocale(), 'found' => $answer->isFound(), 'answer' => $answer->getAnswer(), 'sources' => $answer->getSources(), 'hits' => $answer->getHitCount(), 'updated' => $answer->getUpdatedAt()->format('Y-m-d H:i')], $this->entityManager->getRepository(AiSearchAnswer::class)->findBy([], ['updatedAt' => 'DESC'], self::LIMIT));
    }

    // A kept answer deleted
    /**
     * @param int $answer id of the answer
     *
     * @return array{id: int}
     */
    public function delete(int $answer): array
    {
        $this->guard->role('site-role-admin', 'Only an administrator deletes an AI search answer.');
        $this->entityManager->remove($this->entityManager->find(AiSearchAnswer::class, $answer) ?? throw new ToolCallException(sprintf('No AI search answer %d.', $answer)));
        $this->entityManager->flush();

        return ['id' => $answer];
    }
}
