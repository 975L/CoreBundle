<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Service;

use c975L\UiBundle\Entity\Form;
use c975L\UiBundle\Entity\Report;
use c975L\UiBundle\Entity\ReportSetting;
use c975L\UiBundle\Model\ReportTarget;
use c975L\UiBundle\Registry\ReportTargetRegistry;
use c975L\UiBundle\Repository\ReportSettingRepository;
use Doctrine\ORM\EntityManagerInterface;

// Everything reports decide between being written and being read: a report taken in, and the level a kind of thing or one thing is set at - kept out of the controllers so the public form, the back office and the agents reach the same rules
class ReportService
{
    // Days a report is kept, its treatment living in the site's inbox or ticketing and the row only there for the back office and the console reading it
    public const int RETENTION_DAYS = 365;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ReportNotifier $reportNotifier,
        private readonly ReportSettingRepository $settingRepository,
        private readonly ReportTargetRegistry $targetRegistry,
        private readonly ReportPolicy $reportPolicy,
        private readonly FormSubmissionLabeller $labeller,
    ) {
    }

    // A report about one thing, what it is called and where it is shown copied from what its owner resolved and never from what the visitor sent
    public function create(string $type, string $key, int $step, ReportTarget $target, string $locale): Report
    {
        return new Report()
            ->setOwnerType($type)
            ->setOwnerKey($key)
            ->setStep($step)
            ->setLabel($target->label)
            ->setWhere($target->where)
            ->setUrl($target->url)
            ->setLocale($locale)
        ;
    }

    // What the visitor typed in the report form: the message, then every field an administrator added under its label, the whole stored as their words; their address kept apart, only ever the reply-to
    public function fill(Report $report, Form $uiForm, array $data): Report
    {
        $lines = [trim((string) ($data[ReportFormSeeder::MESSAGE_FIELD] ?? ''))];
        foreach ($this->labeller->labelledFields($uiForm, $data, [ReportFormSeeder::MESSAGE_FIELD, ReportFormSeeder::EMAIL_FIELD]) as $label => $value) {
            if (\is_scalar($value) && '' !== trim((string) $value)) {
                $lines[] = $label . ': ' . trim((string) $value);
            }
        }
        $email = $data[ReportFormSeeder::EMAIL_FIELD] ?? null;

        return $report
            ->setMessage(mb_substr(trim(implode("\n", $lines)), 0, Report::MAX_MESSAGE_LENGTH))
            ->setEmail(\is_string($email) && '' !== $email && mb_strlen($email) <= Report::MAX_EMAIL_LENGTH ? $email : null)
        ;
    }

    // Stores what a visitor just reported, then tells the site
    public function submit(Report $report): void
    {
        $this->entityManager->persist($report);
        $this->entityManager->flush();

        // After the flush and its result ignored: what the visitor wrote is stored whatever the mailer answers
        $this->reportNotifier->notify($report);
    }

    // Sets a kind of thing (empty key) or one thing to on, off, or back to what the level above says (null); a back-office screen editing the thing itself sets it even while it is not shown yet, a draft say
    /**
     * @throws \InvalidArgumentException for a kind no installed bundle offers, or a thing its owner does not show
     */
    public function setState(string $type, string $key, ?bool $enabled, bool $mustBeShown = true): void
    {
        $key = trim($key);
        if (!$this->targetRegistry->has($type)) {
            throw new \InvalidArgumentException(sprintf('No installed bundle lets visitors report on "%s".', $type));
        }
        if ($mustBeShown && ReportSetting::WHOLE_TYPE !== $key && null !== $enabled && null === $this->targetRegistry->resolve($type, $key)) {
            throw new \InvalidArgumentException(sprintf('Nothing shown under "%s" "%s".', $type, $key));
        }

        $setting = $this->settingRepository->findOneByOwner($type, $key);
        if (null === $enabled) {
            if (null !== $setting) {
                $this->entityManager->remove($setting);
            }
        } else {
            $setting ??= new ReportSetting()->setOwnerType($type)->setOwnerKey($key);
            $this->entityManager->persist($setting->setEnabled($enabled));
        }

        $this->entityManager->flush();
        $this->reportPolicy->reset();
    }
}
