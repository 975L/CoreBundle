<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Entity;

use c975L\ConfigBundle\Repository\ChildInvitationRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

// A parent's invitation to another one to follow a child's profile: the address it was sent to, which alone can accept it, and the hash of the token its link carries, valid a few days and once
#[ORM\Entity(repositoryClass: ChildInvitationRepository::class)]
#[ORM\Table(name: 'site_child_invitation')]
class ChildInvitation
{
    // How long the link of an invitation stays valid
    public const string VALIDITY = '+7 days';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Child $child = null;

    #[ORM\Column(length: 180)]
    #[Assert\Length(max: 180)]
    private ?string $email = null;

    // The sha256 of the token, the token itself living in the link alone
    #[ORM\Column(length: 64, unique: true)]
    #[Assert\Length(max: 64)]
    private ?string $tokenHash = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $expiresAt = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getChild(): ?Child
    {
        return $this->child;
    }

    public function setChild(Child $child): static
    {
        $this->child = $child;

        return $this;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = mb_strtolower(trim($email));

        return $this;
    }

    public function getTokenHash(): ?string
    {
        return $this->tokenHash;
    }

    public function setTokenHash(string $tokenHash): static
    {
        $this->tokenHash = $tokenHash;

        return $this;
    }

    public function getExpiresAt(): ?\DateTimeImmutable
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
        return null !== $this->expiresAt && $this->expiresAt > $now;
    }
}
