<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Entity;

use c975L\ConfigBundle\Contract\UserInterface;
use c975L\ConfigBundle\Repository\InvitationRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

// An administrator's invitation to enter the site: the address it was sent to, the hash of the token its link carries, valid a few days, and what the account is tied to once in; deleted as soon as it is accepted
#[ORM\Entity(repositoryClass: InvitationRepository::class)]
#[ORM\Table(name: 'site_invitation')]
class Invitation implements \Stringable
{
    // How long the link of an invitation stays valid
    public const string VALIDITY = '+7 days';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank]
    #[Assert\Email]
    #[Assert\Length(max: 180)]
    private string $email = '';

    // The sha256 of the token, the token itself living in the link alone
    #[ORM\Column(length: 64, unique: true)]
    #[Assert\Length(max: 64)]
    private string $tokenHash = '';

    // The key of the target the account is tied to (see InvitationTargetInterface), null for an account alone
    #[ORM\Column(length: 50, nullable: true)]
    #[Assert\Length(max: 50)]
    private ?string $target = null;

    // What the target finds its own row by
    #[ORM\Column(length: 100, nullable: true)]
    #[Assert\Length(max: 100)]
    private ?string $reference = null;

    // What the reference was called when the invitation was made, the list then asking the targets nothing
    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    private ?string $subject = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?UserInterface $invitedBy = null;

    #[ORM\Column]
    private \DateTimeImmutable $creation;

    #[ORM\Column]
    private \DateTimeImmutable $expiresAt;

    public function __construct()
    {
        $this->creation = new \DateTimeImmutable();
        $this->expiresAt = new \DateTimeImmutable(self::VALIDITY);
    }

    public function __toString(): string
    {
        return $this->email;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(?string $email): static
    {
        $this->email = mb_strtolower(trim((string) $email));

        return $this;
    }

    public function getTokenHash(): string
    {
        return $this->tokenHash;
    }

    public function setTokenHash(string $tokenHash): static
    {
        $this->tokenHash = $tokenHash;

        return $this;
    }

    public function getTarget(): ?string
    {
        return $this->target;
    }

    public function getReference(): ?string
    {
        return $this->reference;
    }

    public function getSubject(): ?string
    {
        return $this->subject;
    }

    // What the account is tied to once in, the three going together
    public function tieTo(string $target, string $reference, string $subject): static
    {
        $this->target = $target;
        $this->reference = $reference;
        $this->subject = mb_substr($subject, 0, 255);

        return $this;
    }

    public function getInvitedBy(): ?UserInterface
    {
        return $this->invitedBy;
    }

    public function setInvitedBy(?UserInterface $invitedBy): static
    {
        $this->invitedBy = $invitedBy;

        return $this;
    }

    public function getCreation(): \DateTimeImmutable
    {
        return $this->creation;
    }

    public function getExpiresAt(): \DateTimeImmutable
    {
        return $this->expiresAt;
    }

    public function setExpiresAt(\DateTimeImmutable $expiresAt): static
    {
        $this->expiresAt = $expiresAt;

        return $this;
    }

    // Whether the link can still be followed
    public function isValid(\DateTimeImmutable $now = new \DateTimeImmutable()): bool
    {
        return $this->expiresAt > $now;
    }
}
