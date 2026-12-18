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
use c975L\ConfigBundle\Repository\PasskeyRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

// A device a member signs in from with their fingerprint, their face or its code: the public half of a key whose private half never leaves it (see PasskeyManager). A copy of the table opens no account, and nothing of the fingerprint or the face ever reaches the site
#[ORM\Entity(repositoryClass: PasskeyRepository::class)]
#[ORM\Table(name: 'site_passkey')]
class Passkey
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    // "CASCADE": a key is nothing without its account. An account anonymized rather than deleted loses its keys through AppTokenSubscriber
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?UserInterface $user = null;

    // The sha256 of the id the device gives its key, too long itself (up to 1023 bytes) for a unique index
    #[ORM\Column(length: 64, unique: true)]
    #[Assert\Length(max: 64)]
    private ?string $credentialHash = null;

    // The key as web-auth/webauthn-lib reads it back: its id, its public half, its counter
    #[ORM\Column(type: Types::TEXT)]
    private ?string $record = null;

    // The device as its browser names it, so a member can tell their keys apart
    #[ORM\Column(length: 100, nullable: true)]
    #[Assert\Length(max: 100)]
    private ?string $label = null;

    // The provider ("Google") that had opened the session the key was added in, null for a password: the account may hold a password nobody knows, which a session opened by this key has to say too (see AccountController)
    #[ORM\Column(length: 50, nullable: true)]
    #[Assert\Length(max: 50)]
    private ?string $provider = null;

    #[ORM\Column]
    private \DateTimeImmutable $creation;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $lastUse = null;

    public function __construct()
    {
        $this->creation = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): ?UserInterface
    {
        return $this->user;
    }

    public function setUser(UserInterface $user): static
    {
        $this->user = $user;

        return $this;
    }

    public function getCredentialHash(): ?string
    {
        return $this->credentialHash;
    }

    public function setCredentialHash(string $credentialHash): static
    {
        $this->credentialHash = $credentialHash;

        return $this;
    }

    public function getRecord(): ?string
    {
        return $this->record;
    }

    public function setRecord(string $record): static
    {
        $this->record = $record;

        return $this;
    }

    public function getLabel(): ?string
    {
        return $this->label;
    }

    public function setLabel(?string $label): static
    {
        $this->label = $label;

        return $this;
    }

    public function getProvider(): ?string
    {
        return $this->provider;
    }

    public function setProvider(?string $provider): static
    {
        $this->provider = $provider;

        return $this;
    }

    public function getCreation(): \DateTimeImmutable
    {
        return $this->creation;
    }

    public function getLastUse(): ?\DateTimeImmutable
    {
        return $this->lastUse;
    }

    public function setLastUse(?\DateTimeImmutable $lastUse): static
    {
        $this->lastUse = $lastUse;

        return $this;
    }
}
