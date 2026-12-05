<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Mcp;

use c975L\ConfigBundle\Tests\Mcp\McpGuardTestTrait;
use c975L\UiBundle\Mcp\ReportTools;
use c975L\UiBundle\Registry\ReportTargetRegistry;
use c975L\UiBundle\Repository\ReportRepository;
use c975L\UiBundle\Repository\ReportSettingRepository;
use c975L\UiBundle\Service\ReportPolicy;
use c975L\UiBundle\Service\ReportService;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Contracts\Translation\TranslatorInterface;

class ReportToolsTest extends TestCase
{
    use McpGuardTestTrait;

    private function tools(?ReportService $service = null, array $roles = ['site-role-editor', 'site-role-admin']): ReportTools
    {
        $registry = $this->createStub(ReportTargetRegistry::class);
        $registry->method('types')->willReturn(['page' => new TranslatableMessage('label.page')]);
        $registry->method('isReportedByDefault')->willReturn(true);
        $policy = $this->createStub(ReportPolicy::class);
        $policy->method('isSiteEnabled')->willReturn(true);
        $policy->method('isTypeEnabled')->willReturn(false);
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnArgument(0);

        return new ReportTools(
            $this->createStub(ReportRepository::class),
            $this->createStub(ReportSettingRepository::class),
            $registry,
            $policy,
            $service ?? $this->createStub(ReportService::class),
            $translator,
            $this->guard($roles),
        );
    }

    // The list and the settings read, the edit writes
    public function testTools(): void
    {
        $tools = iterator_to_array($this->tools()->getMcpTools(), false);

        $this->assertSame(['ui_report_list', 'ui_report_settings', 'ui_report_setting_edit'], array_map(static fn ($tool): string => $tool->name, $tools));
        $this->assertSame([false, false, true], array_map(static fn ($tool): bool => $tool->writes, $tools));
    }

    // The three levels as they stand
    public function testSettings(): void
    {
        $this->assertSame(['site' => true, 'types' => [['type' => 'page', 'label' => 'label.page', 'enabled' => false, 'byDefault' => true]], 'things' => []], $this->tools()->settings());
    }

    // A kind or a thing set through the same rule as the back office, inherit going back to the level above
    public function testEdit(): void
    {
        $service = $this->createMock(ReportService::class);
        $service->expects($this->once())->method('setState')->with('page', 'item-1', null);

        $this->tools($service)->edit('page', 'inherit', 'item-1');
    }

    // A state the tool does not know is refused
    public function testEditRefusesAnUnknownState(): void
    {
        $this->assertSame('The state is one of: on, off, inherit.', $this->refusal(fn () => $this->tools()->edit('page', 'maybe')));
    }

    // What the service refuses comes back as the tool's refusal
    public function testEditRelaysARefusal(): void
    {
        $service = $this->createStub(ReportService::class);
        $service->method('setState')->willThrowException(new \InvalidArgumentException('Nothing shown under "page" "item-9".'));

        $this->assertSame('Nothing shown under "page" "item-9".', $this->refusal(fn () => $this->tools($service)->edit('page', 'off', 'item-9')));
    }

    // An editor reads the reports but does not set where they are taken
    public function testAnEditorMayNotEdit(): void
    {
        $this->assertSame('This account may not set where visitors may report.', $this->refusal(fn () => $this->tools(roles: ['site-role-editor'])->edit('page', 'off')));
    }
}
