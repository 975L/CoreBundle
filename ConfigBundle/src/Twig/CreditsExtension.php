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
use Twig\Attribute\AsTwigFunction;

// Footer "Made by"/"Hosted by" modes, read here so the legacy bool value of upgraded sites is handled in one place
class CreditsExtension
{
    public const MODE_NONE = 'none';
    public const MODE_LOGO = 'logo';
    public const MODE_NAME = 'name';
    public const MODE_LOGO_NAME = 'logo-name';

    // The same list, in the same order, as the "choices" both entries declare in config/configs.json
    public const MODES = [
        self::MODE_NONE,
        self::MODE_LOGO,
        self::MODE_NAME,
        self::MODE_LOGO_NAME,
    ];

    public const WORDING_MADE = 'made';
    public const WORDING_POWERED = 'powered';

    // The same list, in the same order, as the "choices" the "made-by-wording" entry declares in config/configs.json
    public const WORDINGS = [
        self::WORDING_MADE,
        self::WORDING_POWERED,
    ];

    public function __construct(
        private readonly ConfigServiceInterface $configService,
    ) {
    }

    // The mode a "display-*-by" config asks for, always one of MODES
    #[AsTwigFunction('credits_mode')]
    public function getCreditsMode(string $slug): string
    {
        $value = $this->configService->get($slug);

        if (is_string($value) && in_array($value, self::MODES, true)) {
            return $value;
        }

        // Both entries were "bool" until 10/08/2026 and load-all never rewrites values, so true/false, bool or string, still means the logo
        return $this->configService->getBool($value) ? self::MODE_LOGO : self::MODE_NONE;
    }

    // The translation key the "Made by" credits label uses, "made-by-wording" telling apart a site built by the credited party ("Made by") from one only running its system ("Powered by")
    #[AsTwigFunction('made_by_label')]
    public function getMadeByLabel(): string
    {
        return self::WORDING_POWERED === $this->configService->get('made-by-wording') ? 'label.powered_by' : 'label.made_by';
    }
}
