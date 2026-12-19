<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Service;

use c975L\ConfigBundle\Entity\Invitation;
use c975L\ConfigBundle\Repository\InvitationRepository;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ConfigBundle\Service\InvitationSender;
use c975L\ConfigBundle\Service\InvitationTargetRegistry;
use c975L\ConfigBundle\Service\LocalizedUrlGenerator;
use c975L\ConfigBundle\Tests\Fixtures\InvitationTargetStub;
use c975L\UiBundle\Model\EmailSendRequest;
use c975L\UiBundle\Service\EmailService;
use c975L\UiBundle\Service\EmailTemplateRenderer;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\Translation\TranslatorInterface;

class InvitationSenderTest extends TestCase
{
    private ?string $token = null;

    private ?EmailSendRequest $sent = null;

    // Tied to what a bundle knows under its own words, alone when nothing is named, none for what leads to nothing
    public function testPrepare(): void
    {
        $sender = $this->sender();

        $this->assertNull($sender->prepare()?->getTarget());
        $this->assertInstanceOf(Invitation::class, $sender->prepare());
        $this->assertSame('Item 1', $sender->prepare('catalog', 'item-1')?->getSubject());
        $this->assertNull($sender->prepare('catalog', 'item-2'));
        $this->assertNull($sender->prepare('catalog'));
        $this->assertNull($sender->prepare('shelf', 'item-1'));
        $this->assertNull($sender->prepare(null, 'item-1'));
    }

    // Kept under the hash of the token its link alone carries, the ones waiting for the same address and reference replaced
    public function testSend(): void
    {
        $previous = new Invitation();
        $invitation = new Invitation()->tieTo('catalog', 'item-1', 'Item 1')->setEmail('user@example.com');
        $repository = $this->createMock(InvitationRepository::class);
        $repository->expects($this->once())->method('findBy')->with(['email' => 'user@example.com', 'target' => 'catalog', 'reference' => 'item-1'])->willReturn([$previous, $invitation]);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->once())->method('remove')->with($previous);
        $entityManager->expects($this->once())->method('persist')->with($invitation);
        $entityManager->expects($this->once())->method('flush');

        $this->assertTrue($this->sender($repository, $entityManager)->send($invitation));
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', (string) $this->token);
        $this->assertSame(hash('sha256', (string) $this->token), $invitation->getTokenHash());
        $this->assertSame('user@example.com', $this->sent?->to);
        $this->assertSame('https://example.com/' . $this->token, $this->sent->html);
    }

    // Sent again, an invitation out of date gets a new link and its 7 days back
    public function testSendAgain(): void
    {
        $invitation = new Invitation()->setEmail('user@example.com')->setTokenHash('old')->setExpiresAt(new \DateTimeImmutable('-1 day'));

        $this->sender()->send($invitation);

        $this->assertNotSame('old', $invitation->getTokenHash());
        $this->assertTrue($invitation->isValid(new \DateTimeImmutable('+6 days')));
    }

    // An email that did not leave, or whose template was deleted from the back office, is told to the administrator
    public function testSendTellsAnEmailThatDidNotLeave(): void
    {
        $this->assertFalse($this->sender(mailed: false)->send(new Invitation()));
        $this->assertFalse($this->sender(template: false)->send(new Invitation()));
    }

    // The sender over the collaborators given, its email's body being the link
    private function sender(?InvitationRepository $repository = null, ?EntityManagerInterface $entityManager = null, bool $mailed = true, bool $template = true): InvitationSender
    {
        $renderer = $this->createStub(EmailTemplateRenderer::class);
        $renderer->method('renderNamed')->willReturnCallback(static fn (string $name, array $variables): ?string => $template ? $variables['invitation_url'] : null);
        $emailService = $this->createStub(EmailService::class);
        $emailService->method('send')->willReturnCallback(function (EmailSendRequest $request) use ($mailed): bool {
            $this->sent = $request;

            return $mailed;
        });
        $localizedUrl = $this->createStub(LocalizedUrlGenerator::class);
        $localizedUrl->method('path')->willReturnCallback(fn (string $route, array $parameters): string => 'https://example.com/' . $this->token = $parameters['token']);
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('getLocale')->willReturn('en');

        return new InvitationSender(
            $repository ?? $this->createStub(InvitationRepository::class),
            new InvitationTargetRegistry([new InvitationTargetStub()]),
            $entityManager ?? $this->createStub(EntityManagerInterface::class),
            $renderer,
            $emailService,
            $this->createStub(ConfigServiceInterface::class),
            $translator,
            $localizedUrl,
        );
    }
}
