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
use c975L\UiBundle\Entity\Report;
use c975L\UiBundle\Model\EmailSendRequest;
use c975L\UiBundle\Service\EmailService;
use c975L\UiBundle\Service\ReportNotifier;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\Translation\TranslatorInterface;

class ReportNotifierTest extends TestCase
{
    // Plain text to the site, in its own language, the visitor's address as the reply-to only
    public function testTheSiteIsToldInPlainText(): void
    {
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnCallback(static fn (string $id, array $parameters, string $domain, ?string $locale): string => $id . '|' . $locale . '|' . implode(',', $parameters));
        $configService = $this->createStub(ConfigServiceInterface::class);
        $configService->method('get')->willReturn('site-1');
        $sent = null;
        $emailService = $this->createMock(EmailService::class);
        $emailService->expects($this->once())->method('send')->willReturnCallback(static function (EmailSendRequest $request) use (&$sent): bool {
            $sent = $request;

            return true;
        });
        $report = new Report()->setLabel('item-1')->setUrl('/item-1')->setMessage('<b>message-1</b>')->setEmail('visitor@example.com');

        new ReportNotifier($emailService, $configService, $translator, 'fr')->notify($report);

        $this->assertSame('site-1 - label.report_submitted_notification|fr|', $sent->subject);
        $this->assertSame('visitor@example.com', $sent->replyTo);
        $this->assertNull($sent->to);
        $this->assertNull($sent->html);
        $this->assertStringContainsString('<b>message-1</b>', (string) $sent->text);
    }
}
