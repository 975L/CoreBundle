<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Contract;

use Symfony\Contracts\Service\ResetInterface;

// Implement when success leads to a url known only after handle(), winning over "successUrl"; ResetInterface keeps it per request
interface SuccessUrlFormActionInterface extends FormActionInterface, ResetInterface
{
    // Null to fall back on the Form's own "successUrl", then on the page the visitor came from
    public function getSuccessUrl(): ?string;
}
