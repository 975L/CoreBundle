<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Entity;

use c975L\ConfigBundle\Attribute\ActivityLogIgnored;
use c975L\ConfigBundle\Repository\HealthCheckResultRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

// One row per check run kept as history, purged by HealthCheckRetentionPurger since backup rows are added every six hours
#[ORM\Entity(repositoryClass: HealthCheckResultRepository::class)]
#[ORM\Table(name: 'site_health_check_result')]
#[ActivityLogIgnored]
#[ORM\Index(columns: ['url', 'kind', 'checked_at'], name: 'idx_health_check_url_kind_date')]
// The latest rows of one kind, read on every dashboard display (see BackupAlertProvider)
#[ORM\Index(columns: ['kind', 'checked_at'], name: 'idx_health_check_kind_date')]
// The last days of the trend chart (see HealthCheckResultRepository::findStatusCountsByDate())
#[ORM\Index(columns: ['checked_at', 'url', 'kind'], name: 'idx_health_check_date_url_kind')]
class HealthCheckResult
{
    public const STATUS_OK = 'ok';
    public const STATUS_WARNING = 'warning';
    public const STATUS_ERROR = 'error';
    // Unreachable verdict, check not run or probes refused, neutral and hidden by default as nobody can act on it
    public const STATUS_SKIPPED = 'skipped';

    // The length of the url, label and edit url columns: a longer value is cut rather than failing the single flush a whole run is written in
    public const int COLUMN_LENGTH = 255;

    public const STATUSES = [
        self::STATUS_OK,
        self::STATUS_WARNING,
        self::STATUS_ERROR,
        self::STATUS_SKIPPED,
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    // Provider identifier, eg. "pagespeed" (see HealthCheckProviderInterface::getKind())
    #[ORM\Column(length: 50)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 50)]
    private string $kind;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    private string $url;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    private ?string $label = null;

    // CRUD edit URL of the row's entity, null for site-wide checks, separate from the tested url
    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    private ?string $editUrl = null;

    #[ORM\Column(length: 20)]
    #[Assert\Choice(choices: self::STATUSES)]
    #[Assert\Length(max: 20)]
    private string $status;

    // Short human-readable line shown in the dashboard table, eg. "Perf 82 · A11y 91 · Bonnes pratiques 100 · SEO 95 · 2 erreurs console"
    #[ORM\Column(type: Types::TEXT)]
    private string $summary;

    // Raw provider payload (scores, audit refs, header list...) shown on the detail view, shape is provider-specific
    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $details = null;

    #[ORM\Column(name: 'checked_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $checkedAt;

    // Acknowledgement hiding a row from view and alerts, per row so an unfixed problem returns next run
    #[ORM\Column(name: 'acknowledged_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $acknowledgedAt = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getKind(): string
    {
        return $this->kind;
    }

    public function setKind(string $kind): static
    {
        $this->kind = $kind;

        return $this;
    }

    public function getUrl(): string
    {
        return $this->url;
    }

    public function setUrl(string $url): static
    {
        $this->url = mb_substr($url, 0, self::COLUMN_LENGTH);

        return $this;
    }

    public function getLabel(): ?string
    {
        return $this->label;
    }

    public function setLabel(?string $label): static
    {
        $this->label = null !== $label ? mb_substr($label, 0, self::COLUMN_LENGTH) : null;

        return $this;
    }

    public function getEditUrl(): ?string
    {
        return $this->editUrl;
    }

    public function setEditUrl(?string $editUrl): static
    {
        $this->editUrl = null !== $editUrl ? mb_substr($editUrl, 0, self::COLUMN_LENGTH) : null;

        return $this;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getSummary(): string
    {
        return $this->summary;
    }

    public function setSummary(string $summary): static
    {
        $this->summary = $summary;

        return $this;
    }

    public function getDetails(): ?array
    {
        return $this->details;
    }

    public function setDetails(?array $details): static
    {
        $this->details = $details;

        return $this;
    }

    public function getCheckedAt(): \DateTimeInterface
    {
        return $this->checkedAt;
    }

    public function setCheckedAt(\DateTimeInterface $checkedAt): static
    {
        $this->checkedAt = \DateTimeImmutable::createFromInterface($checkedAt);

        return $this;
    }

    public function getAcknowledgedAt(): ?\DateTimeInterface
    {
        return $this->acknowledgedAt;
    }

    public function setAcknowledgedAt(?\DateTimeInterface $acknowledgedAt): static
    {
        $this->acknowledgedAt = null === $acknowledgedAt ? null : \DateTimeImmutable::createFromInterface($acknowledgedAt);

        return $this;
    }

    public function isAcknowledged(): bool
    {
        return null !== $this->acknowledgedAt;
    }
}
