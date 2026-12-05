<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Service;

use c975L\UiBundle\Entity\Form;
use c975L\UiBundle\Entity\FormField;
use c975L\UiBundle\Entity\Report;
use c975L\UiBundle\Entity\ReportSetting;
use c975L\UiBundle\Model\ReportTarget;
use c975L\UiBundle\Registry\ReportTargetRegistry;
use c975L\UiBundle\Repository\ReportSettingRepository;
use c975L\UiBundle\Service\FormSubmissionLabeller;
use c975L\UiBundle\Service\ReportNotifier;
use c975L\UiBundle\Service\ReportPolicy;
use c975L\UiBundle\Service\ReportService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\Translation\TranslatorInterface;

class ReportServiceTest extends TestCase
{
    private function service(?EntityManagerInterface $entityManager = null, ?ReportNotifier $notifier = null, ?ReportSetting $existing = null, ?ReportTarget $target = null): ReportService
    {
        $registry = $this->createStub(ReportTargetRegistry::class);
        $registry->method('has')->willReturnCallback(static fn (string $type): bool => 'page' === $type);
        $registry->method('resolve')->willReturn($target);
        $repository = $this->createStub(ReportSettingRepository::class);
        $repository->method('findOneByOwner')->willReturn($existing);

        return new ReportService(
            $entityManager ?? $this->createStub(EntityManagerInterface::class),
            $notifier ?? $this->createStub(ReportNotifier::class),
            $repository,
            $registry,
            $this->createStub(ReportPolicy::class),
            new FormSubmissionLabeller($this->createStub(TranslatorInterface::class)),
        );
    }

    // What a report is about comes from what its owner resolved, never from the visitor
    public function testCreateCopiesTheResolvedTarget(): void
    {
        $report = $this->service()->create('page', 'item-1', 2, new ReportTarget('item-1', '/item-1', 'step-2'), 'fr');

        $this->assertSame(['page', 'item-1', 2, 'item-1', 'step-2', '/item-1', 'fr'], [$report->getOwnerType(), $report->getOwnerKey(), $report->getStep(), $report->getLabel(), $report->getWhere(), $report->getUrl(), $report->getLocale()]);
    }

    // A label or an url longer than its column is cut, an owner's value never failing the visitor's report
    public function testCreateCutsWhatOutgrowsItsColumn(): void
    {
        $report = $this->service()->create('page', 'item-1', 0, new ReportTarget(str_repeat('a', 300), '/' . str_repeat('b', 600), null), 'fr');

        $this->assertSame([255, 500], [mb_strlen($report->getLabel()), mb_strlen($report->getUrl())]);
    }

    // Stored first, the site told after
    public function testSubmitStoresThenNotifies(): void
    {
        $calls = new \ArrayObject();
        $entityManager = $this->createStub(EntityManagerInterface::class);
        $entityManager->method('flush')->willReturnCallback(static function () use ($calls): void {
            $calls[] = 'flush';
        });
        $notifier = $this->createMock(ReportNotifier::class);
        $notifier->expects($this->once())->method('notify')->willReturnCallback(static function () use ($calls): bool {
            $calls[] = 'notify';

            return true;
        });

        $this->service($entityManager, $notifier)->submit(new Report());

        $this->assertSame(['flush', 'notify'], $calls->getArrayCopy());
    }

    // A kind no installed bundle offers is refused
    public function testSetStateRefusesAnUnknownKind(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->service()->setState('book', '', false);
    }

    // A thing its owner does not show is refused
    public function testSetStateRefusesAnUnknownThing(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->service()->setState('page', 'item-9', true);
    }

    // A new row for a whole kind
    public function testSetStateWritesAWholeKind(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->once())->method('persist')->with($this->callback(static fn (ReportSetting $setting): bool => 'page' === $setting->getOwnerType() && $setting->isWholeType() && !$setting->isEnabled()));

        $this->service($entityManager)->setState('page', '', false);
    }

    // Inherit removes the row, the level above deciding again
    public function testInheritRemovesTheRow(): void
    {
        $existing = new ReportSetting()->setOwnerType('page')->setOwnerKey('item-1');
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->once())->method('remove')->with($existing);

        $this->service($entityManager, existing: $existing)->setState('page', 'item-1', null);
    }

    // The report form as seeded, plus one field an administrator added
    private function reportForm(): Form
    {
        $form = new Form()->setName('report');
        foreach ([['message', FormField::TYPE_TEXTAREA, 'Message'], ['email', FormField::TYPE_EMAIL, 'E-mail'], ['browser', FormField::TYPE_TEXT, 'Browser']] as [$name, $type, $label]) {
            $form->addField(new FormField()->setName($name)->setType($type)->setLabel($label));
        }

        return $form;
    }

    // The message first, an added field under its label after it, the address kept apart
    public function testFillReadsTheMessageThenTheAddedFields(): void
    {
        $report = $this->service()->fill(new Report(), $this->reportForm(), ['message' => ' Broken link ', 'email' => 'visitor@example.com', 'browser' => 'Firefox', 'captcha' => 'token']);

        $this->assertSame("Broken link\nBrowser: Firefox", $report->getMessage());
        $this->assertSame('visitor@example.com', $report->getEmail());
    }

    // An empty address is none, a message too long is cut to what the column keeps
    public function testFillBoundsWhatTheVisitorTyped(): void
    {
        $report = $this->service()->fill(new Report(), $this->reportForm(), ['message' => str_repeat('a', Report::MAX_MESSAGE_LENGTH + 10), 'email' => '', 'browser' => null]);

        $this->assertSame(Report::MAX_MESSAGE_LENGTH, mb_strlen((string) $report->getMessage()));
        $this->assertNull($report->getEmail());
    }
}
