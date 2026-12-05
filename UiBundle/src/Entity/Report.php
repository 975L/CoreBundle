<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Entity;

use c975L\UiBundle\Repository\ReportRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

// A problem a visitor reported on one thing of the site. The thing is named rather than related (see $ownerType), and what it was called, where it was shown and which step was meant are copied at the time, so a report still reads right once the thing is renamed or gone
#[ORM\Entity(repositoryClass: ReportRepository::class)]
#[ORM\Table(name: 'site_report')]
#[ORM\Index(name: 'idx_report_created_at', columns: ['created_at'])]
class Report implements \Stringable
{
    // Longest text a visitor may send, the column being a TEXT and the limit therefore ours to set
    public const int MAX_MESSAGE_LENGTH = 4000;

    // Longest address kept, the column's own length
    public const int MAX_EMAIL_LENGTH = 180;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    // The short stable string the owning bundle chose for its kind of thing (see ReportTargetProviderInterface)
    #[ORM\Column(length: 50)]
    #[Assert\Length(max: 50)]
    private string $ownerType = '';

    // The thing's id or slug, a string so a film named by its slug is reported like a page named by its id
    #[ORM\Column(length: 100)]
    #[Assert\Length(max: 100)]
    private string $ownerKey = '';

    // 0 for the whole thing, else the 1-based number of the step concerned
    #[ORM\Column(type: Types::SMALLINT, options: ['default' => 0])]
    #[Assert\PositiveOrZero]
    private int $step = 0;

    #[ORM\Column(length: 255)]
    #[Assert\Length(max: 255)]
    private string $label = '';

    #[ORM\Column(name: 'step_label', length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    private ?string $where = null;

    #[ORM\Column(length: 500)]
    #[Assert\Length(max: 500)]
    private string $url = '';

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank]
    #[Assert\Length(max: self::MAX_MESSAGE_LENGTH)]
    private ?string $message = null;

    // Optional: how the site answers whoever reported, never sent anything by the site itself
    #[ORM\Column(length: self::MAX_EMAIL_LENGTH, nullable: true)]
    #[Assert\Email]
    #[Assert\Length(max: self::MAX_EMAIL_LENGTH)]
    private ?string $email = null;

    #[ORM\Column(length: 10)]
    #[Assert\Length(max: 10)]
    private string $locale = '';

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function __toString(): string
    {
        return null === $this->where ? $this->label : $this->label . ' - ' . $this->where;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getOwnerType(): string
    {
        return $this->ownerType;
    }

    public function setOwnerType(string $ownerType): self
    {
        $this->ownerType = $ownerType;

        return $this;
    }

    public function getOwnerKey(): string
    {
        return $this->ownerKey;
    }

    public function setOwnerKey(string $ownerKey): self
    {
        $this->ownerKey = $ownerKey;

        return $this;
    }

    public function getStep(): int
    {
        return $this->step;
    }

    public function setStep(int $step): self
    {
        $this->step = $step;

        return $this;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function setLabel(string $label): self
    {
        $this->label = mb_substr($label, 0, 255);

        return $this;
    }

    public function getWhere(): ?string
    {
        return $this->where;
    }

    public function setWhere(?string $where): self
    {
        $this->where = null === $where ? null : mb_substr($where, 0, 255);

        return $this;
    }

    public function getUrl(): string
    {
        return $this->url;
    }

    // Cut to the column, an owner's url being read rather than checked
    public function setUrl(string $url): self
    {
        $this->url = mb_substr($url, 0, 500);

        return $this;
    }

    public function getMessage(): ?string
    {
        return $this->message;
    }

    public function setMessage(?string $message): self
    {
        $this->message = $message;

        return $this;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(?string $email): self
    {
        $this->email = null === $email || '' === trim($email) ? null : trim($email);

        return $this;
    }

    public function getLocale(): string
    {
        return $this->locale;
    }

    public function setLocale(string $locale): self
    {
        $this->locale = $locale;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): self
    {
        $this->createdAt = $createdAt;

        return $this;
    }
}
