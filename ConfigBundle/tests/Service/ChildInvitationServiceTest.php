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
use c975L\ConfigBundle\Entity\ChildInvitation;
use c975L\ConfigBundle\Repository\ChildInvitationRepository;
use c975L\ConfigBundle\Service\ChildInvitationService;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ConfigBundle\Service\LocalizedUrlGenerator;
use c975L\ConfigBundle\Service\SiteLocales;
use c975L\ConfigBundle\Tests\Fixtures\UserStub;
use c975L\UiBundle\Model\EmailSendRequest;
use c975L\UiBundle\Service\EmailService;
use c975L\UiBundle\Service\EmailTemplateRenderer;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class ChildInvitationServiceTest extends TestCase
{
    // The invitation kept under the hash of the token its link carries, mailed to the address given in the inviter's language, one sent before replaced
    public function testInvite(): void
    {
        $previous = new ChildInvitation();
        $repository = $this->createStub(ChildInvitationRepository::class);
        $repository->method('findBy')->willReturn([$previous]);
        $persisted = null;
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->once())->method('remove')->with($previous);
        $entityManager->method('persist')->willReturnCallback(static function (object $invitation) use (&$persisted): void {
            $persisted = $invitation;
        });
        $token = null;
        $urlGenerator = $this->createStub(UrlGeneratorInterface::class);
        $urlGenerator->method('generate')->willReturnCallback(static function (string $route, array $parameters) use (&$token): string {
            $token = $parameters['token'];

            return 'https://example.com/' . $route . '/' . ($parameters['_locale'] ?? '') . '/' . $token;
        });
        $url = null;
        $renderer = $this->createStub(EmailTemplateRenderer::class);
        $renderer->method('renderNamed')->willReturnCallback(static function (string $name, array $variables) use (&$url): string {
            $url = $variables['invitation_url'];

            return '<p>body</p>';
        });
        $sent = null;
        $emailService = $this->createStub(EmailService::class);
        $emailService->method('send')->willReturnCallback(static function (EmailSendRequest $request) use (&$sent): bool {
            $sent = $request;

            return true;
        });

        $this->service($repository, $entityManager, $renderer, $emailService, $urlGenerator)->invite(new Child()->setPseudo('item-1'), ' Other@Example.com ', new UserStub('parent@example.com'));

        $this->assertInstanceOf(ChildInvitation::class, $persisted);
        $this->assertSame(hash('sha256', (string) $token), $persisted->getTokenHash());
        $this->assertSame('https://example.com/config_child_invitation_localized/en/' . $token, $url);
        $this->assertSame('other@example.com', $sent?->to);
        $this->assertSame('<p>body</p>', $sent->html);
        $this->assertFalse($sent->wrapLayout);
    }

    // What the link offers: nothing once out of date, nothing more to a parent already, nothing to another address, else to accept
    public function testState(): void
    {
        $parent = new UserStub('parent@example.com');
        $invited = new UserStub('other@example.com');
        $invitation = $this->invitation($parent, 'other@example.com', '+1 day');
        $service = $this->service();

        $this->assertSame(ChildInvitationService::STATE_INVALID, $service->state(null, $invited));
        $this->assertSame(ChildInvitationService::STATE_INVALID, $service->state($this->invitation($parent, 'other@example.com', '-1 day'), $invited));
        $this->assertSame(ChildInvitationService::STATE_PARENT, $service->state($invitation, $parent));
        $this->assertSame(ChildInvitationService::STATE_OTHER, $service->state($invitation, new UserStub('third@example.com')));
        $this->assertSame(ChildInvitationService::STATE_VALID, $service->state($invitation, $invited));
    }

    // Accepted, the account follows the profile and the invitation is used up
    public function testAccept(): void
    {
        $invited = new UserStub('other@example.com');
        $invitation = $this->invitation(new UserStub('parent@example.com'), 'other@example.com', '+1 day');
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->once())->method('remove')->with($invitation);

        $this->service(entityManager: $entityManager)->accept($invitation, $invited);

        $this->assertTrue($invitation->getChild()?->hasParent($invited));
    }

    // An invitation of a profile of the parent given, sent to the address given, valid until the moment given
    private function invitation(UserStub $parent, string $email, string $expiresAt): ChildInvitation
    {
        return new ChildInvitation()->setChild(new Child()->setParent($parent))->setEmail($email)->setExpiresAt(new \DateTimeImmutable($expiresAt));
    }

    // The service over the collaborators given, stubs otherwise
    private function service(
        ?ChildInvitationRepository $repository = null,
        ?EntityManagerInterface $entityManager = null,
        ?EmailTemplateRenderer $renderer = null,
        ?EmailService $emailService = null,
        ?UrlGeneratorInterface $urlGenerator = null,
    ): ChildInvitationService {
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('getLocale')->willReturn('en');

        return new ChildInvitationService(
            $repository ?? $this->createStub(ChildInvitationRepository::class),
            $entityManager ?? $this->createStub(EntityManagerInterface::class),
            $renderer ?? $this->createStub(EmailTemplateRenderer::class),
            $emailService ?? $this->createStub(EmailService::class),
            $this->createStub(ConfigServiceInterface::class),
            $translator,
            new LocalizedUrlGenerator($urlGenerator ?? $this->createStub(UrlGeneratorInterface::class), new SiteLocales(['fr', 'en'], 'fr'), new RequestStack()),
        );
    }
}
