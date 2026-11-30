<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Mcp;

use c975L\ConfigBundle\Entity\NotFound;
use c975L\ConfigBundle\Repository\NotFoundRepository;
use Doctrine\ORM\EntityManagerInterface;
use Mcp\Server\Exception\ToolCallException;

// The broken links on the site's MCP endpoint, with the roles of their back office screen (see NotFoundCrudController): read by an editor with the page that links to each, dismissed by an administrator - a redirect added on the path taking its line off by itself (see RedirectTools)
class NotFoundTools
{
    // Broken links a list gives by default
    public const int LIMIT = 50;

    // Broken links a list gives at most
    public const int MAX_LIMIT = 200;

    public function __construct(
        private readonly NotFoundRepository $notFoundRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly McpGuard $guard,
    ) {
    }

    /** @return iterable<McpTool> */
    public function getMcpTools(): iterable
    {
        yield new McpTool('config_not_found_list', 'Broken links', 'The paths of the site visitors were sent to and that answer 404, the latest seen first, each with the last page linking to it, whether that page is of the site itself, and its hits; only the links of the site or only those of other sites when asked.', $this->list(...));
        yield new McpTool('config_not_found_delete', 'Dismiss a broken link', 'Takes a broken link off the list without redirecting it, listed again on its next hit; for an administrator.', $this->delete(...), false, true);
    }

    // The broken links, the latest seen first
    /**
     * @param ?bool $internal true for the links of the site itself only, false for those of other sites only
     * @param ?int  $limit    broken links given, 50 by default, 200 at most
     *
     * @return list<array{id: ?int, path: ?string, referer: ?string, internal: bool, hits: int, firstSeen: ?string, lastSeen: ?string}>
     */
    public function list(?bool $internal = null, ?int $limit = null): array
    {
        $this->guard->role('site-role-editor', 'This account may not read the broken links.');

        return array_values(array_map($this->summary(...), $this->notFoundRepository->findForAgents($internal, max(1, min($limit ?? self::LIMIT, self::MAX_LIMIT)))));
    }

    // A broken link taken off the list, as only an administrator does on the back office
    /**
     * @param int $notFound id of the broken link
     *
     * @return array{id: int, path: ?string, deleted: true}
     */
    public function delete(int $notFound): array
    {
        $this->guard->role('site-role-admin', 'This account may not dismiss a broken link.');
        $found = $this->notFoundRepository->find($notFound);
        if (!$found instanceof NotFound) {
            throw new ToolCallException(sprintf('No broken link %d.', $notFound));
        }
        $path = $found->getPath();
        $this->entityManager->remove($found);
        $this->entityManager->flush();

        return ['id' => $notFound, 'path' => $path, 'deleted' => true];
    }

    // A broken link as the tools give it
    /** @return array{id: ?int, path: ?string, referer: ?string, internal: bool, hits: int, firstSeen: ?string, lastSeen: ?string} */
    private function summary(NotFound $notFound): array
    {
        return [
            'id' => $notFound->getId(),
            'path' => $notFound->getPath(),
            'referer' => $notFound->getReferer(),
            'internal' => $notFound->isInternal(),
            'hits' => $notFound->getHits(),
            'firstSeen' => $notFound->getFirstSeen()?->format('Y-m-d H:i'),
            'lastSeen' => $notFound->getLastSeen()?->format('Y-m-d H:i'),
        ];
    }
}
