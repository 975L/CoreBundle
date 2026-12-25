<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Mcp;

// What the site's own urls answer, on the site's MCP endpoint: the redirects, the broken links and the url descriptions, each joined from its tools class
class ConfigMcpProvider implements McpToolProviderInterface
{
    public function __construct(
        private readonly RedirectTools $redirectTools,
        private readonly NotFoundTools $notFoundTools,
        private readonly UrlMetadataTools $urlMetadataTools,
        private readonly AccountTools $accountTools,
        private readonly ConfigEntryTools $configEntryTools,
        private readonly ChildTools $childTools,
        private readonly InvitationTools $invitationTools,
    ) {
    }

    public function getMcpKey(): string
    {
        return 'config';
    }

    public function getMcpInstructions(): string
    {
        return 'The broken links are the paths of the site visitors were sent to that answer 404, each with the last page linking to it: a link of the site itself is fixed where it is written, any other answered by a redirect. A redirect sends an old path to an url, or answers 410 Gone for a path removed for good; it works at once and takes the path off the broken links, deleting one staying an administrator\'s. The url descriptions give the title, description and share image of the urls no page or item describes; their paths come from the bundles and their image is set by a human, on the back office. An administrator reads the accounts and approves a registration waiting for it, roles, switching off and anonymizing staying on the back office; invites someone by email, the link opening their account once they choose a password, sends an invitation again or cancels it; reads the children\'s profiles an account follows on a site offering them, a parent alone making and changing them from their account; reads the activity log, and adds a note to it for a change made outside the back office and these tools, theirs being logged by themselves; reads and writes the configuration entries, a secret never given nor written, the entries deciding who may do what written on the back office only. Every account lists and revokes its own agent tokens, a token being made on the back office only.';
    }

    public function getMcpTools(): iterable
    {
        yield from $this->notFoundTools->getMcpTools();
        yield from $this->redirectTools->getMcpTools();
        yield from $this->urlMetadataTools->getMcpTools();
        yield from $this->accountTools->getMcpTools();
        yield from $this->invitationTools->getMcpTools();
        yield from $this->childTools->getMcpTools();
        yield from $this->configEntryTools->getMcpTools();
    }
}
