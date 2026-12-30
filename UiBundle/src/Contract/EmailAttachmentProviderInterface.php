<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Contract;

use c975L\UiBundle\Model\EmailAttachment;
use Symfony\Contracts\Translation\TranslatableInterface;

// Declares documents a bundle can draw to attach to emails; which ones travel is the admin's choice on EmailTemplate (auto-discovered)
interface EmailAttachmentProviderInterface
{
    // The documents this provider can draw; kinds are stored in the template row, so never rename them in place
    /**
     * @return array<string, TranslatableInterface> kind => how the builder names it, each carrying its own
     *                                              translation domain: a document declared by a shop is named in
     *                                              that bundle's own catalogue, not in this one's
     */
    public function getAttachmentKinds(): array;

    // The document, or null rather than an exception when there is nothing to attach, as an email beats an unconfirmed order
    /**
     * @param array<string, mixed> $context what the caller was sending about - e.g. "basket", plus the "locale" the
     *                                      recipient is being written to, which is the language the document is drawn in
     */
    public function createAttachment(string $kind, array $context): ?EmailAttachment;
}
