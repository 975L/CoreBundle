<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Service;

use c975L\ConfigBundle\Service\PasskeyNotifier;
use c975L\ConfigBundle\Tests\Fixtures\UserStub;
use c975L\UiBundle\Model\EmailSendRequest;
use c975L\UiBundle\Service\EmailService;
use c975L\UiBundle\Service\EmailTemplateRenderer;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\Translation\TranslatorInterface;

class PasskeyNotifierTest extends TestCase
{
    // The account's own address is told of the device
    public function testTheAccountIsTold(): void
    {
        $emailService = $this->createMock(EmailService::class);
        $emailService->expects($this->once())->method('send')->with($this->callback(static fn (EmailSendRequest $request): bool => 'user@example.test' === $request->to));

        $this->notifier($emailService, '<html>notice</html>')->notifyAdded(new UserStub('user@example.test'));
    }

    // A template deleted from the back office sends nothing rather than an empty email
    public function testNothingIsSentWithoutTheTemplate(): void
    {
        $emailService = $this->createMock(EmailService::class);
        $emailService->expects($this->never())->method('send');

        $this->notifier($emailService, null)->notifyAdded(new UserStub('user@example.test'));
    }

    private function notifier(EmailService $emailService, ?string $html): PasskeyNotifier
    {
        $renderer = $this->createStub(EmailTemplateRenderer::class);
        $renderer->method('renderNamed')->willReturn($html);
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnArgument(0);

        return new PasskeyNotifier($emailService, $renderer, $translator);
    }
}
