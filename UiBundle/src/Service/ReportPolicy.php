<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Service;

use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\UiBundle\Entity\Form;
use c975L\UiBundle\Entity\ReportSetting;
use c975L\UiBundle\Registry\ReportTargetRegistry;
use c975L\UiBundle\Repository\FormRepository;
use c975L\UiBundle\Repository\ReportSettingRepository;

// Whether visitors may report a problem on one thing, read on three levels, each taking the one above unless it says otherwise: the site ("ui-enable-reports"), the kind of thing (as its bundle says until an administrator sets it, see ReportTargetProviderInterface::isReportedByDefault()), then the thing itself. Read where the link is drawn and again where a report is taken in, a cached page or a forged post never outliving a switch
class ReportPolicy
{
    public const string ENABLE_SLUG = 'ui-enable-reports';

    // The tag a fragment drawing a report link is cached under, emptied whenever a level changes (see ReportCacheInvalidationListener)
    public const string CACHE_TAG = 'ui_report';

    /** @var array<string, array<string, bool>> */
    private array $statesByType = [];

    // The report form as read in this request, false until it is
    private Form | false | null $form = false;

    public function __construct(
        private readonly ConfigServiceInterface $configService,
        private readonly ReportSettingRepository $settingRepository,
        private readonly ReportTargetRegistry $targetRegistry,
        private readonly FormRepository $formRepository,
    ) {
    }

    // The site's own switch, off until an administrator turns it on, and while the report form is missing or switched off
    public function isSiteEnabled(): bool
    {
        return $this->configService->hasParameter(self::ENABLE_SLUG)
            && $this->configService->getBool($this->configService->get(self::ENABLE_SLUG))
            && null !== $this->form();
    }

    // The report form the visitors fill (see ReportFormSeeder), null when it is missing or switched off; read once per request
    public function form(): ?Form
    {
        if (false === $this->form) {
            $this->form = $this->formRepository->findEnabledByName(ReportFormSeeder::FORM_NAME);
        }

        return $this->form;
    }

    // Whether a whole kind of thing is open to reports, as its bundle says until an administrator sets it
    public function isTypeEnabled(string $type): bool
    {
        return $this->targetRegistry->has($type) && ($this->states($type)[ReportSetting::WHOLE_TYPE] ?? $this->targetRegistry->isReportedByDefault($type));
    }

    // Whether one thing is open to reports, the site and its kind deciding unless it says otherwise
    public function isEnabled(string $type, string $key): bool
    {
        if (!$this->isSiteEnabled() || !$this->targetRegistry->has($type)) {
            return false;
        }

        $states = $this->states($type);

        return $states[$key] ?? $states[ReportSetting::WHOLE_TYPE] ?? $this->targetRegistry->isReportedByDefault($type);
    }

    // The settings of one kind, read once per request whatever the number of links a page draws
    /** @return array<string, bool> */
    private function states(string $type): array
    {
        return $this->statesByType[$type] ??= $this->settingRepository->findStatesForType($type);
    }

    // Forgets what was read, once a level is written in this same request
    public function reset(): void
    {
        $this->statesByType = [];
        $this->form = false;
    }
}
