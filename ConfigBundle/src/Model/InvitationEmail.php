<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Model;

// The email a target writes its invitations with: its subject, the template a provider declares (see EmailTemplateProviderInterface) and what fills it, "site" and "invitation_url" being added by InvitationSender
readonly class InvitationEmail
{
    /** @param array<string, string> $variables */
    public function __construct(
        public string $subject,
        public string $template,
        public array $variables = [],
    ) {
    }
}
