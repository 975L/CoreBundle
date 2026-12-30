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
use c975L\ConfigBundle\Repository\ChildRepository;
use c975L\ConfigBundle\Service\ChildRecoveryMailer;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ConfigBundle\Service\LocalizedUrlGenerator;
use c975L\ConfigBundle\Tests\Fixtures\UserStub;
use c975L\UiBundle\Model\EmailSendRequest;
use c975L\UiBundle\Service\EmailService;
use c975L\UiBundle\Service\EmailTemplateRenderer;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\Translation\TranslatorInterface;

class ChildRecoveryMailerTest extends TestCase
{
    // The parent receives every pseudo they follow and the way to the profiles
    public function testTheParentReceivesThePseudos(): void
    {
        $renderer = $this->createMock(EmailTemplateRenderer::class);
        $renderer->expects($this->once())->method('renderNamed')
            ->with(ChildRecoveryMailer::EMAIL_TEMPLATE, ['pseudos' => 'item-1, item-2', 'children_url' => 'https://example.test/account/children'], 'fr')
            ->willReturn('<html>pseudos</html>');
        $emailService = $this->createMock(EmailService::class);
        $emailService->expects($this->once())->method('send')->with($this->callback(static fn (EmailSendRequest $request): bool => 'parent@example.test' === $request->to));

        $this->mailer(new UserStub('parent@example.test')->setIsEnabled(true), [new Child()->setPseudo('item-1'), new Child()->setPseudo('item-2')], $renderer, $emailService)->send('parent@example.test');
    }

    // A look-alike address finds the account under an accent-insensitive collation: the pseudos still go to the parent alone
    public function testTheMailGoesToTheAddressOfTheAccount(): void
    {
        $renderer = $this->createStub(EmailTemplateRenderer::class);
        $renderer->method('renderNamed')->willReturn('<html>pseudos</html>');
        $emailService = $this->createMock(EmailService::class);
        $emailService->expects($this->once())->method('send')->with($this->callback(static fn (EmailSendRequest $request): bool => 'parent@example.test' === $request->to));

        $this->mailer(new UserStub('parent@example.test')->setIsEnabled(true), [new Child()->setPseudo('item-1')], $renderer, $emailService)->send('párent@example.test');
    }

    // No account, one switched off, or no profile: nothing leaves
    public function testNothingLeavesToAnybodyElse(): void
    {
        $renderer = $this->createStub(EmailTemplateRenderer::class);
        $renderer->method('renderNamed')->willReturn('<html>pseudos</html>');
        $emailService = $this->createMock(EmailService::class);
        $emailService->expects($this->never())->method('send');
        $children = [new Child()->setPseudo('item-1')];

        $this->mailer(null, $children, $renderer, $emailService)->send('parent@example.test');
        $this->mailer(new UserStub('parent@example.test')->setIsEnabled(false), $children, $renderer, $emailService)->send('parent@example.test');
        $this->mailer(new UserStub('parent@example.test')->setIsEnabled(true), [], $renderer, $emailService)->send('parent@example.test');
    }

    /** @param list<Child> $children */
    private function mailer(?UserStub $parent, array $children, EmailTemplateRenderer $renderer, EmailService $emailService): ChildRecoveryMailer
    {
        $accounts = $this->createStub(EntityRepository::class);
        $accounts->method('findOneBy')->willReturn($parent);
        $entityManager = $this->createStub(EntityManagerInterface::class);
        $entityManager->method('getRepository')->willReturn($accounts);
        $childRepository = $this->createStub(ChildRepository::class);
        $childRepository->method('findByParent')->willReturn($children);
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('getLocale')->willReturn('fr');
        $translator->method('trans')->willReturnArgument(0);
        $localizedUrl = $this->createStub(LocalizedUrlGenerator::class);
        $localizedUrl->method('path')->willReturn('https://example.test/account/children');

        return new ChildRecoveryMailer($entityManager, $childRepository, $renderer, $emailService, $this->createStub(ConfigServiceInterface::class), $translator, $localizedUrl);
    }
}
