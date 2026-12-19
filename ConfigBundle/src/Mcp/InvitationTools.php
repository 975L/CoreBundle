<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Mcp;

use c975L\ConfigBundle\Contract\UserInterface;
use c975L\ConfigBundle\Entity\Invitation;
use c975L\ConfigBundle\Repository\InvitationRepository;
use c975L\ConfigBundle\Service\InvitationSender;
use Doctrine\ORM\EntityManagerInterface;
use Mcp\Server\Exception\ToolCallException;
use Symfony\Bundle\SecurityBundle\Security;

// The invitations to enter the site as an agent may touch them, an administrator's as on their screen: listed, sent, sent again and cancelled, the link itself only ever read in the email
class InvitationTools
{
    // Rows a list gives at most
    private const int LIMIT = 100;

    public function __construct(
        private readonly McpGuard $guard,
        private readonly Security $security,
        private readonly InvitationRepository $invitationRepository,
        private readonly InvitationSender $invitationSender,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    /** @return iterable<McpTool> */
    public function getMcpTools(): iterable
    {
        yield new McpTool('config_invitations', 'Invitations', 'For an administrator: the invitations to enter the site still waiting for an answer, the latest first, each with its address, what its account will be tied to, its last day and whether its link still works. One accepted leaves the list.', $this->invitations(...));
        yield new McpTool('config_invitation_send', 'Send an invitation', 'For an administrator: emails someone a link valid 7 days to enter the site, their account opened confirmed and approved once they choose a password. Sent at once, so only to an address the user gave. A target and its reference tie the account to something of a bundle, whose instructions name them.', $this->send(...), true);
        yield new McpTool('config_invitation_resend', 'Send an invitation again', 'For an administrator: emails a new link valid 7 days for an invitation of the list, the one sent before no longer working.', $this->resend(...), true);
        yield new McpTool('config_invitation_cancel', 'Cancel an invitation', 'For an administrator: deletes an invitation, its link no longer working.', $this->cancel(...), true, true);
    }

    // The invitations waiting, the latest first
    /** @return list<array<string, mixed>> */
    public function invitations(): array
    {
        $this->admin();

        return array_map($this->row(...), $this->invitationRepository->findBy([], ['creation' => 'DESC'], self::LIMIT));
    }

    // An invitation made and mailed through the service the screen uses
    /**
     * @param string  $email     the address invited
     * @param ?string $target    what the account is tied to, as a bundle's instructions name it
     * @param ?string $reference which one of the target
     *
     * @return array<string, mixed>
     */
    public function send(string $email, ?string $target = null, ?string $reference = null): array
    {
        $this->admin();
        $invitation = $this->invitationSender->prepare($target, $reference) ?? throw new ToolCallException('This target and reference lead to nothing on this site.');
        $user = $this->security->getUser();
        $invitation->setEmail($email)->setInvitedBy($user instanceof UserInterface ? $user : null);
        $this->guard->valid($invitation);

        return $this->sent($invitation);
    }

    // A new link mailed for an invitation of the list
    /**
     * @param int $invitation id of the invitation, as config_invitations lists it
     *
     * @return array<string, mixed>
     */
    public function resend(int $invitation): array
    {
        return $this->sent($this->found($invitation));
    }

    // An invitation deleted, its link with it
    /**
     * @param int $invitation id of the invitation, as config_invitations lists it
     *
     * @return array{id: int}
     */
    public function cancel(int $invitation): array
    {
        $this->entityManager->remove($this->found($invitation));
        $this->entityManager->flush();

        return ['id' => $invitation];
    }

    // The invitation as sent, the agent told when its email did not leave
    /** @return array<string, mixed> */
    private function sent(Invitation $invitation): array
    {
        if (!$this->invitationSender->send($invitation)) {
            throw new ToolCallException(sprintf('The invitation %d is kept but its email did not leave: send it again once the emails of the site work.', $invitation->getId()));
        }

        return $this->row($invitation);
    }

    // What an agent reads of an invitation, never its token
    /** @return array<string, mixed> */
    private function row(Invitation $invitation): array
    {
        return [
            'id' => $invitation->getId(),
            'email' => $invitation->getEmail(),
            'target' => $invitation->getTarget(),
            'reference' => $invitation->getReference(),
            'subject' => $invitation->getSubject(),
            'creation' => $invitation->getCreation()->format('Y-m-d H:i'),
            'expiration' => $invitation->getExpiresAt()->format('Y-m-d H:i'),
            'valid' => $invitation->isValid(),
        ];
    }

    // The invitation of that id, for an administrator alone
    private function found(int $id): Invitation
    {
        $this->admin();

        return $this->invitationRepository->find($id) ?? throw new ToolCallException(sprintf('No invitation %d is waiting.', $id));
    }

    // The invitations are the administrator's, as on their screen
    private function admin(): void
    {
        $this->guard->role('site-role-admin', 'This account may not manage the invitations.');
    }
}
