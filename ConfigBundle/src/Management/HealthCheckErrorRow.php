<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Management;

use c975L\ConfigBundle\Entity\HealthCheckResult;
use Symfony\Contracts\Translation\TranslatorInterface;

// Builds the "check blew up" warning row, never error, so an API outage is not mailed as a broken page
class HealthCheckErrorRow
{
    // Takes the message, not the \Throwable, so rows can be built later, $domain being the caller's
    public static function build(TranslatorInterface $translator, string $domain, string $url, ?string $label, string $translationId, string $message, ?string $editUrl = null): array
    {
        return [
            'url' => $url,
            'label' => $label,
            'status' => HealthCheckResult::STATUS_WARNING,
            'summary' => $translator->trans($translationId, ['%message%' => $message], $domain),
            'details' => ['error' => $message],
            'editUrl' => $editUrl,
        ];
    }
}
