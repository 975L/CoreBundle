<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Service;

use c975L\ConfigBundle\Contract\InvitationTargetInterface;
use c975L\ConfigBundle\Entity\Invitation;
use c975L\ConfigBundle\Repository\InvitationRepository;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ConfigBundle\Service\InvitationSender;
use c975L\ConfigBundle\Service\InvitationTargetRegistry;
use c975L\ConfigBundle\Service\LocalizedUrlGenerator;
use c975L\ConfigBundle\Tests\Fixtures\InvitationEmailTargetStub;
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

    /** @var array{string, array<string, string>}|null */
    private ?array $rendered = null;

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

    // A target writes its invitations in its own words, the link staying the sender's
    public function testSendInTheWordsOfTheTarget(): void
    {
        $this->sender(target: new InvitationEmailTargetStub())->send(new Invitation()->tieTo('catalog', 'item-1', 'Item 1'));

        $this->assertSame('Join Item 1 en', $this->sent?->subject);
        $this->assertSame(['catalog_invitation', ['item' => 'Item 1', 'invitation_url' => 'https://example.com/' . $this->token, 'site' => '']], $this->rendered);
    }

    // An account alone, a target without an email of its own or one writing none for this invitation keep the site's
    public function testSendInTheWordsOfTheSite(): void
    {
        $tied = static fn (): Invitation => new Invitation()->tieTo('catalog', 'item-1', 'Item 1');
        foreach ([[new InvitationEmailTargetStub(), new Invitation()], [new InvitationTargetStub(), $tied()], [new InvitationEmailTargetStub(false), $tied()]] as [$target, $invitation]) {
            $this->rendered = null;
            $this->sent = null;
            $this->sender(target: $target)->send($invitation);

            $this->assertSame(InvitationSender::EMAIL_TEMPLATE, $this->rendered[0] ?? null);
            $this->assertSame('label.invitation_subject', $this->sent?->subject);
        }
    }

    // The sender over the collaborators given, its email's body being the link
    private function sender(?InvitationRepository $repository = null, ?EntityManagerInterface $entityManager = null, bool $mailed = true, bool $template = true, InvitationTargetInterface $target = new InvitationTargetStub()): InvitationSender
    {
        $renderer = $this->createStub(EmailTemplateRenderer::class);
        $renderer->method('renderNamed')->willReturnCallback(function (string $name, array $variables) use ($template): ?string {
            $this->rendered = [$name, $variables];

            return $template ? $variables['invitation_url'] : null;
        });
        $emailService = $this->createStub(EmailService::class);
        $emailService->method('send')->willReturnCallback(function (EmailSendRequest $request) use ($mailed): bool {
            $this->sent = $request;

            return $mailed;
        });
        $localizedUrl = $this->createStub(LocalizedUrlGenerator::class);
        $localizedUrl->method('path')->willReturnCallback(fn (string $route, array $parameters): string => 'https://example.com/' . $this->token = $parameters['token']);
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('getLocale')->willReturn('en');
        $translator->method('trans')->willReturnArgument(0);

        return new InvitationSender(
            $repository ?? $this->createStub(InvitationRepository::class),
            new InvitationTargetRegistry([$target]),
            $entityManager ?? $this->createStub(EntityManagerInterface::class),
            $renderer,
            $emailService,
            $this->createStub(ConfigServiceInterface::class),
            $translator,
            $localizedUrl,
        );
    }
}
