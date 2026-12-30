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
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Attribute\AsTwigFunction;

class CopyrightExtension
{
    public function __construct(
        private readonly ConfigServiceInterface $configService,
        private readonly TranslatorInterface $translator,
    ) {
    }

    // "© firstYear - currentYear", optionally followed by the site name with the locale's punctuation, shared by layouts, e-mails and menu links
    #[AsTwigFunction('site_copyright')]
    public function getCopyright(bool $withSiteName = true): string
    {
        $firstOnlineDate = $this->configService->get('site-first-online-date');
        $currentYear = date('Y');

        // A free-text date strtotime() can't read counts as no date, else date() would render the epoch "© 1970" on every page
        $firstTimestamp = $firstOnlineDate ? strtotime((string) $firstOnlineDate) : false;
        $firstYear = false !== $firstTimestamp ? date('Y', $firstTimestamp) : null;

        $copyright = (null === $firstYear || $firstYear === $currentYear)
            ? '© ' . $currentYear
            : '© ' . $firstYear . ' - ' . $currentYear;

        $siteName = $withSiteName ? $this->configService->get('site-name') : null;
        if (!$siteName) {
            return $copyright;
        }

        $separator = \in_array($this->translator->getLocale(), ['fr', 'es'], true) ? ' : ' : ': ';

        return $copyright . $separator . $siteName;
    }
}
