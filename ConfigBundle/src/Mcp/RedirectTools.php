<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Mcp;

use c975L\ConfigBundle\Entity\Redirect;
use c975L\ConfigBundle\Repository\RedirectRepository;
use Doctrine\ORM\EntityManagerInterface;
use Mcp\Server\Exception\ToolCallException;

// The redirects on the site's MCP endpoint, with the roles of their back office screen (see RedirectCrudController): listed, added and written by an editor, deleted by an administrator - each written through the ORM, so the redirects' cache tag is emptied and the path's line in the broken links taken off as on the back office
class RedirectTools
{
    // Redirects a list gives by default
    public const int LIMIT = 50;

    // Redirects a list gives at most
    public const int MAX_LIMIT = 200;

    public function __construct(
        private readonly RedirectRepository $redirectRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly McpGuard $guard,
    ) {
    }

    /** @return iterable<McpTool> */
    public function getMcpTools(): iterable
    {
        yield new McpTool('config_redirect_list', 'Redirects', 'The redirects whose old path or destination holds the search words, every one without them, only the gone ones or only the others when asked, by old path.', $this->list(...));
        yield new McpTool('config_redirect_create', 'Add a redirect', 'Sends an old path of the site to an url, permanently unless told otherwise, or answers 410 Gone for a path removed with nothing to send to; the path leaves the broken links at once.', $this->create(...), true);
        yield new McpTool('config_redirect_edit', 'Write a redirect', 'Changes only the old path, destination, permanence or gone state given of a redirect, the change answering at once.', $this->edit(...), true);
        yield new McpTool('config_redirect_delete', 'Delete a redirect', 'Removes a redirect, its old path answering 404 again; for an administrator.', $this->delete(...), false, true);
    }

    // The redirects holding the words, by old path
    /**
     * @param ?string $search words looked for in the old path and the destination
     * @param ?bool   $gone   true for the gone ones only, false for the redirecting ones only
     * @param ?int    $limit  redirects given, 50 by default, 200 at most
     *
     * @return list<array{id: ?int, fromPath: ?string, toUrl: ?string, permanent: bool, gone: bool}>
     */
    public function list(?string $search = null, ?bool $gone = null, ?int $limit = null): array
    {
        $this->editor();

        return array_values(array_map($this->summary(...), $this->redirectRepository->findForAgents($search, $gone, max(1, min($limit ?? self::LIMIT, self::MAX_LIMIT)))));
    }

    // A redirect added as the back office adds one, refused by the entity's constraints (a path already redirected, a destination missing, a static file)
    /**
     * @param string  $fromPath  old path of the site, a full url giving its path
     * @param ?string $toUrl     destination, a path of the site or a full url, left out for a gone path
     * @param bool    $permanent 301 when true, 302 when false
     * @param bool    $gone      answers 410 Gone rather than redirecting
     *
     * @return array{id: ?int, fromPath: ?string, toUrl: ?string, permanent: bool, gone: bool}
     */
    public function create(string $fromPath, ?string $toUrl = null, bool $permanent = true, bool $gone = false): array
    {
        $this->editor();
        // An empty path would be normalized into the home page's
        if ('' === trim($fromPath)) {
            throw new ToolCallException('The old path is empty.');
        }
        $redirect = new Redirect()
            ->setFromPath(self::path($fromPath))
            ->setToUrl(self::text($toUrl))
            ->setPermanent($permanent)
            ->setGone($gone);
        $this->guard->valid($redirect);
        $this->entityManager->persist($redirect);
        $this->entityManager->flush();

        return $this->summary($redirect);
    }

    // A redirect's fields changed, only those given, an empty destination clearing it
    /**
     * @param int     $redirect  id of the redirect
     * @param ?string $fromPath  new old path, a full url giving its path
     * @param ?string $toUrl     new destination, empty to clear it on a gone path
     * @param ?bool   $permanent 301 when true, 302 when false
     * @param ?bool   $gone      answers 410 Gone rather than redirecting
     *
     * @return array{id: ?int, fromPath: ?string, toUrl: ?string, permanent: bool, gone: bool}
     */
    public function edit(int $redirect, ?string $fromPath = null, ?string $toUrl = null, ?bool $permanent = null, ?bool $gone = null): array
    {
        $this->editor();
        $found = $this->found($redirect);
        if ('' !== trim((string) $fromPath)) {
            $found->setFromPath(self::path((string) $fromPath));
        }
        if (null !== $toUrl) {
            $found->setToUrl(self::text($toUrl));
        }
        $found->setPermanent($permanent ?? $found->isPermanent())->setGone($gone ?? $found->isGone());
        $this->guard->valid($found);
        $this->entityManager->flush();

        return $this->summary($found);
    }

    // A redirect removed, as only an administrator does on the back office
    /**
     * @param int $redirect id of the redirect
     *
     * @return array{id: int, fromPath: ?string, deleted: true}
     */
    public function delete(int $redirect): array
    {
        $this->guard->role('site-role-admin', 'This account may not delete a redirect.');
        $found = $this->found($redirect);
        $fromPath = $found->getFromPath();
        $this->entityManager->remove($found);
        $this->entityManager->flush();

        return ['id' => $redirect, 'fromPath' => $fromPath, 'deleted' => true];
    }

    // The redirects are the editor's business, as on the back office
    private function editor(): void
    {
        $this->guard->role('site-role-editor', 'This account may not work on the redirects.');
    }

    // A redirect by its id
    private function found(int $id): Redirect
    {
        $redirect = $this->redirectRepository->find($id);
        if (!$redirect instanceof Redirect) {
            throw new ToolCallException(sprintf('No redirect %d.', $id));
        }

        return $redirect;
    }

    // The path of what the agent gives, a full url as copied from a search console included, its query left aside as a redirect matches on the path
    private static function path(string $value): string
    {
        $value = trim($value);
        $path = parse_url($value, \PHP_URL_PATH);

        return \is_string($path) && '' !== $path ? $path : $value;
    }

    // A text trimmed, null when empty
    private static function text(?string $value): ?string
    {
        return '' === trim((string) $value) ? null : trim((string) $value);
    }

    // A redirect as the tools give it
    /** @return array{id: ?int, fromPath: ?string, toUrl: ?string, permanent: bool, gone: bool} */
    private function summary(Redirect $redirect): array
    {
        return [
            'id' => $redirect->getId(),
            'fromPath' => $redirect->getFromPath(),
            'toUrl' => $redirect->getToUrl(),
            'permanent' => $redirect->isPermanent(),
            'gone' => $redirect->isGone(),
        ];
    }
}
