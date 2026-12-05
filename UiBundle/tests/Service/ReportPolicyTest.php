<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Service;

use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\UiBundle\Entity\Form;
use c975L\UiBundle\Registry\ReportTargetRegistry;
use c975L\UiBundle\Repository\FormRepository;
use c975L\UiBundle\Repository\ReportSettingRepository;
use c975L\UiBundle\Service\ReportPolicy;
use PHPUnit\Framework\TestCase;

class ReportPolicyTest extends TestCase
{
    // A policy over the site switch, the settings rows of the kind "page", a registry knowing "page", open by default, and "catalog", closed by default and the report form as given (an enabled one by default)
    private function policy(bool $site, array $states = [], ?ReportSettingRepository $repository = null, Form | false | null $form = false, ?FormRepository $formRepository = null): ReportPolicy
    {
        $configService = $this->createStub(ConfigServiceInterface::class);
        $configService->method('hasParameter')->willReturn(true);
        $configService->method('get')->willReturn($site ? 'true' : 'false');
        $configService->method('getBool')->willReturnCallback(static fn (mixed $value): bool => 'true' === $value);
        $registry = $this->createStub(ReportTargetRegistry::class);
        $registry->method('has')->willReturnCallback(static fn (string $type): bool => \in_array($type, ['page', 'catalog'], true));
        $registry->method('isReportedByDefault')->willReturnCallback(static fn (string $type): bool => 'page' === $type);
        if (null === $repository) {
            $repository = $this->createStub(ReportSettingRepository::class);
            $repository->method('findStatesForType')->willReturn($states);
        }

        if (null === $formRepository) {
            $formRepository = $this->createStub(FormRepository::class);
            $formRepository->method('findEnabledByName')->willReturn(false === $form ? new Form()->setEnabled(true) : $form);
        }

        return new ReportPolicy($configService, $repository, $registry, $formRepository);
    }

    // The site switch off closes everything, whatever the levels below say
    public function testTheSiteSwitchClosesEverything(): void
    {
        $this->assertFalse($this->policy(false, ['' => true, 'item-1' => true])->isEnabled('page', 'item-1'));
    }

    // With no row, a kind and its things follow the site
    public function testNoRowFollowsTheSite(): void
    {
        $this->assertTrue($this->policy(true)->isEnabled('page', 'item-1'));
    }

    // A kind nobody offers is never open
    public function testAnUnknownKindIsClosed(): void
    {
        $this->assertFalse($this->policy(true)->isEnabled('book', 'item-1'));
        $this->assertFalse($this->policy(true)->isTypeEnabled('book'));
    }

    // A kind switched off closes its things, one of them reopened on its own
    public function testAThingOverridesItsKind(): void
    {
        $policy = $this->policy(true, ['' => false, 'item-2' => true]);

        $this->assertFalse($policy->isTypeEnabled('page'));
        $this->assertFalse($policy->isEnabled('page', 'item-1'));
        $this->assertTrue($policy->isEnabled('page', 'item-2'));
    }

    // A thing closed on its own inside an open kind
    public function testAThingClosedInsideAnOpenKind(): void
    {
        $this->assertFalse($this->policy(true, ['item-1' => false])->isEnabled('page', 'item-1'));
    }

    // The settings of a kind are read once per request, however many links a page draws
    public function testTheSettingsAreReadOncePerKind(): void
    {
        $repository = $this->createMock(ReportSettingRepository::class);
        $repository->expects($this->once())->method('findStatesForType')->with('page')->willReturn([]);
        $policy = $this->policy(true, repository: $repository);

        $policy->isEnabled('page', 'item-1');
        $policy->isEnabled('page', 'item-2');
    }

    // With the report form deleted or switched off (no enabled form of that name), the site offers no report at all
    public function testAMissingOrDisabledFormClosesEverything(): void
    {
        $this->assertFalse($this->policy(true, form: null)->isSiteEnabled());
        $this->assertFalse($this->policy(true, form: null)->isEnabled('page', 'item-1'));
    }

    // The report form is read once per request, and again once a level is written
    public function testTheFormIsReadOncePerRequest(): void
    {
        $formRepository = $this->createMock(FormRepository::class);
        $formRepository->expects($this->exactly(2))->method('findEnabledByName')->with('report')->willReturn(new Form()->setEnabled(true));
        $policy = $this->policy(true, formRepository: $formRepository);

        $policy->isEnabled('page', 'item-1');
        $policy->isEnabled('page', 'item-2');
        $policy->reset();
        $this->assertNotNull($policy->form());
    }

    // A kind its bundle closes by default stays closed until an administrator opens it, then its things follow
    public function testAKindClosedByDefaultWaitsForAnAdministrator(): void
    {
        $this->assertFalse($this->policy(true)->isTypeEnabled('catalog'));
        $this->assertFalse($this->policy(true)->isEnabled('catalog', 'item-1'));
        $this->assertTrue($this->policy(true, ['' => true])->isEnabled('catalog', 'item-1'));
        $this->assertTrue($this->policy(true, ['item-1' => true])->isEnabled('catalog', 'item-1'));
    }
}
