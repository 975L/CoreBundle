<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Management;

use c975L\ConfigBundle\Entity\Config;
use Symfony\Contracts\Translation\TranslatorInterface;

// Resolves config labels, falling back to app-written clear text instead of the raw "label.xxx" key
class ConfigLabelResolver
{
    public function __construct(
        private readonly TranslatorInterface $translator,
    ) {
    }

    // The translation of the slug-derived key, or the label stored by the import when that key has none - the raw key only remains when there is no stored label either, which at least stays searchable
    public function resolve(Config $config): string
    {
        $key = $config->getLabelTranslationKey();
        $translated = $this->translator->trans($key, [], 'site_config');

        if ($translated !== $key) {
            return $translated;
        }

        return '' !== $config->getLabel() ? $config->getLabel() : $key;
    }
}
