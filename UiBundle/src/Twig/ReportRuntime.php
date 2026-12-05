<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Twig;

use c975L\UiBundle\Controller\ReportController;
use c975L\UiBundle\Service\ReportPolicy;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Environment;
use Twig\Extension\RuntimeExtensionInterface;

// Draws the "report a problem" fold under one thing, or nothing where the site, its kind or the thing itself is closed to reports. A template caching what it draws tags it with ReportPolicy::CACHE_TAG, emptied whenever a level changes
class ReportRuntime implements RuntimeExtensionInterface
{
    public function __construct(
        private readonly ReportPolicy $reportPolicy,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly Environment $twig,
    ) {
    }

    // The fold, or an empty string, for a thing named by its kind and its id or slug, and one of its steps when given
    public function link(string $type, string | int $key, int $step = 0): string
    {
        $key = (string) $key;
        if (!self::isRoutable($type, $key, $step) || !$this->reportPolicy->isEnabled($type, $key)) {
            return '';
        }

        return $this->twig->render('@c975LUi/components/Report/Link.html.twig', [
            'url' => $this->urlGenerator->generate('ui_report_new', ['type' => $type, 'key' => $key, 'step' => $step]),
            'step' => $step,
        ]);
    }

    // Whether the report route takes this type, key and step, a slug it refuses drawing nothing rather than failing the page
    private static function isRoutable(string $type, string $key, int $step): bool
    {
        return 1 === preg_match('/^' . ReportController::TYPE_PATTERN . '$/', $type)
            && 1 === preg_match('/^' . ReportController::KEY_PATTERN . '$/', $key)
            && $step >= 0 && $step <= ReportController::MAX_STEP;
    }

    // Whether a thing is open to reports, for a template drawing its own link
    public function enabled(string $type, string | int $key): bool
    {
        return $this->reportPolicy->isEnabled($type, (string) $key);
    }
}
