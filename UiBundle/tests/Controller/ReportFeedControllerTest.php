<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Controller;

use c975L\ConfigBundle\Security\StatusKeyGuard;
use c975L\UiBundle\Controller\ReportFeedController;
use c975L\UiBundle\Entity\Report;
use c975L\UiBundle\Repository\ReportRepository;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ReportFeedControllerTest extends TestCase
{
    // Without the status key, the route does not exist
    public function testRefusedWithoutTheKey(): void
    {
        $repository = $this->createMock(ReportRepository::class);
        $repository->expects($this->never())->method('findAfter');

        $this->expectException(NotFoundHttpException::class);

        new ReportFeedController($this->createConfiguredStub(StatusKeyGuard::class, ['isGranted' => false]), $repository)->feed(new Request());
    }

    // The reports after the console's cursor, kept out of every cache
    public function testTheReportsAfterTheCursor(): void
    {
        $report = new Report()->setOwnerType('page')->setOwnerKey('item-1')->setLabel('item-1')->setUrl('/item-1')->setMessage('message-1')->setEmail('visitor@example.com')->setLocale('fr');
        $repository = $this->createMock(ReportRepository::class);
        $repository->expects($this->once())->method('findAfter')->with(12, ReportFeedController::LIMIT)->willReturn([$report]);

        $response = new ReportFeedController($this->createConfiguredStub(StatusKeyGuard::class, ['isGranted' => true]), $repository)->feed(new Request(['after' => '12']));
        $rows = json_decode((string) $response->getContent(), true);

        $this->assertSame(['page', 'item-1', 'message-1'], [$rows[0]['type'], $rows[0]['key'], $rows[0]['message']]);
        $this->assertTrue($rows[0]['answerable']);
        // The visitor's address never leaves the site
        $this->assertStringNotContainsString('@', (string) $response->getContent());
        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
    }
}
