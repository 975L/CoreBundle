<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Entity;

use c975L\UiBundle\Repository\ReportSettingRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

// Whether visitors may report on a whole kind of thing (an empty key) or on one thing of it, overriding the level above - no row meaning "as the level above says" (see ReportPolicy)
#[ORM\Entity(repositoryClass: ReportSettingRepository::class)]
#[ORM\Table(name: 'site_report_setting')]
#[ORM\UniqueConstraint(name: 'uniq_report_setting_owner', columns: ['owner_type', 'owner_key'])]
#[UniqueEntity(fields: ['ownerType', 'ownerKey'])]
class ReportSetting implements \Stringable
{
    // The key a row stands for the whole kind of thing under
    public const string WHOLE_TYPE = '';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 50)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 50)]
    private ?string $ownerType = null;

    #[ORM\Column(length: 100, options: ['default' => ''])]
    #[Assert\Length(max: 100)]
    #[Assert\Regex(pattern: '/^[A-Za-z0-9._-]*$/')]
    private string $ownerKey = self::WHOLE_TYPE;

    #[ORM\Column]
    private bool $enabled = true;

    public function __toString(): string
    {
        return self::WHOLE_TYPE === $this->ownerKey ? (string) $this->ownerType : $this->ownerType . '#' . $this->ownerKey;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getOwnerType(): ?string
    {
        return $this->ownerType;
    }

    public function setOwnerType(?string $ownerType): self
    {
        $this->ownerType = $ownerType;

        return $this;
    }

    public function getOwnerKey(): string
    {
        return $this->ownerKey;
    }

    // Accepts what an emptied form field sends, an empty key standing for the whole kind
    public function setOwnerKey(?string $ownerKey): self
    {
        $this->ownerKey = trim((string) $ownerKey);

        return $this;
    }

    public function isWholeType(): bool
    {
        return self::WHOLE_TYPE === $this->ownerKey;
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    public function setEnabled(bool $enabled): self
    {
        $this->enabled = $enabled;

        return $this;
    }
}
