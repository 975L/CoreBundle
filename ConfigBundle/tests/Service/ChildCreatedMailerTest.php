<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Service;

use c975L\ConfigBundle\Entity\Child;
use c975L\ConfigBundle\Service\ChildCreatedMailer;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ConfigBundle\Service\LocalizedUrlGenerator;
use c975L\ConfigBundle\Service\UserCreationNotifier;
use c975L\ConfigBundle\Tests\Fixtures\UserStub;
use c975L\UiBundle\Model\EmailSendRequest;
use c975L\UiBundle\Service\EmailService;
use c975L\UiBundle\Service\EmailTemplateRenderer;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\Translation\TranslatorInterface;

// The summary a parent receives once a child's profile is created, and the site told alongside
class ChildCreatedMailerTest extends TestCase
{
    // The summary goes to the parent with the pseudo and the children's sign-in, never the password, and the site is told
    public function testTheSummaryGoesToTheParentAndTheSiteIsTold(): void
    {
        $renderer = $this->createMock(EmailTemplateRenderer::class);
        $renderer->expects($this->once())
            ->method('renderNamed')
            ->with(ChildCreatedMailer::EMAIL_TEMPLATE, ['pseudo' => 'item-1', 'login_url' => 'https://example.test/kid-sign-in'], 'fr')
            ->willReturn('<html>summary</html>');
        $emailService = $this->createMock(EmailService::class);
        $emailService->expects($this->once())
            ->method('send')
            ->with($this->callback(static fn (EmailSendRequest $request): bool => 'parent@example.test' === $request->to
                && '<html>summary</html>' === $request->html
                && 'label.child_created_subject' === $request->subject))
            ->willReturn(true);
        $notifier = $this->createMock(UserCreationNotifier::class);
        $notifier->expects($this->once())->method('notifyChild');

        $this->mailer($renderer, $emailService, $notifier)->send(new Child()->setPseudo('item-1'), new UserStub('parent@example.test'));
    }

    // A template deleted with nothing declared to fall back on sends no empty summary, the site still told
    public function testNoSummaryWithoutATemplate(): void
    {
        $renderer = $this->createStub(EmailTemplateRenderer::class);
        $renderer->method('renderNamed')->willReturn(null);
        $emailService = $this->createMock(EmailService::class);
        $emailService->expects($this->never())->method('send');
        $notifier = $this->createMock(UserCreationNotifier::class);
        $notifier->expects($this->once())->method('notifyChild');

        $this->mailer($renderer, $emailService, $notifier)->send(new Child()->setPseudo('item-1'), new UserStub('parent@example.test'));
    }

    // The mailer in French, its sign-in link fixed and every subject left as its key
    private function mailer(EmailTemplateRenderer $renderer, EmailService $emailService, UserCreationNotifier $notifier): ChildCreatedMailer
    {
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('getLocale')->willReturn('fr');
        $translator->method('trans')->willReturnArgument(0);
        $localizedUrl = $this->createStub(LocalizedUrlGenerator::class);
        $localizedUrl->method('path')->willReturn('https://example.test/kid-sign-in');

        return new ChildCreatedMailer($renderer, $emailService, $this->createStub(ConfigServiceInterface::class), $translator, $localizedUrl, $notifier);
    }
}
