<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Twig;

use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ConfigBundle\Service\ConfigTranslator;
use Twig\Attribute\AsTwigFunction;

class ConfigExtension
{
    public function __construct(
        private readonly ConfigServiceInterface $configService,
        private readonly ConfigTranslator $configTranslator,
    ) {
    }

    // The language is the page's reading one unless named, as a book renders in its own; single-language sites keep the typed value
    #[AsTwigFunction('config')]
    public function getConfig(string $slug, ?string $locale = null): mixed
    {
        return $this->configTranslator->value($slug, $this->configService->get($slug), $locale);
    }
}
