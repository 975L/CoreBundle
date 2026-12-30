<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Contract;

// Implement to tell where a named Form is reachable beyond "ui_form_submit"; used by "form_url", which falls back to that route
interface FormPageUrlProviderInterface
{
    // Null when this provider has no page for that Form, so the next one gets asked.
    /** @param string $formName the Form's own name, e.g. "register" or "reset_password_request" */
    public function getFormPageUrl(string $formName): ?string;
}
