<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Service;

use Symfony\Component\HttpFoundation\Request;

// Pre-fills and locks Form fields for the next visit via session, only for visitors coming from the caller
class FormPrefillHelper
{
    private const string SESSION_PREFIX = 'ui_form_prefill_';

    // Call right before redirecting the visitor to the Form's page. $values is field name => value, matching Form::getFields()'s names
    public function prefill(Request $request, string $formName, array $values): void
    {
        $request->getSession()->set(self::SESSION_PREFIX . $formName, $values);
    }

    // Reads the stashed values without clearing them, so they survive a failed-validation re-render the same way a query string naturally would - call clear() once the submission actually succeeds
    public function consume(Request $request, string $formName): array
    {
        return $request->getSession()->get(self::SESSION_PREFIX . $formName, []);
    }

    public function clear(Request $request, string $formName): void
    {
        $request->getSession()->remove(self::SESSION_PREFIX . $formName);
    }
}
