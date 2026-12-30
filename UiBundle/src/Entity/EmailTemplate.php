<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Entity;

use c975L\UiBundle\Repository\EmailTemplateRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

// A named email body of EmailBlock rows rendered email-safe, separate from Block whose open kinds don't fit
#[ORM\Entity(repositoryClass: EmailTemplateRepository::class)]
#[ORM\Table(name: 'site_email_template')]
#[ORM\UniqueConstraint(name: 'UNIQ_email_template_name_locale', columns: ['name', 'locale'])]
#[UniqueEntity(fields: ['name', 'locale'], message: 'error.email_template_name_locale_taken')]
class EmailTemplate implements \Stringable
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    // Internal lookup key used by callers, never shown; unique together with the locale
    #[ORM\Column(length: 50)]
    #[Assert\Length(max: 50)]
    private ?string $name = null;

    // The language of this version, emails being read by whoever the site spoke to (see findForRendering fallback)
    #[ORM\Column(length: 5)]
    #[Assert\Length(max: 5)]
    private ?string $locale = null;

    // A template seeded by its owning bundle/app (e.g. a future "form_submission" default) - see EmailTemplateCrudController, which locks "name" and deletion for such rows, same spirit as Form::$restricted
    #[ORM\Column(options: ['default' => false])]
    private bool $restricted = false;

    // Data block names already offered, so backfill never restores one the admin removed
    #[ORM\Column(type: Types::JSON, options: ['default' => '[]'])]
    private array $seededBlocks = [];

    // Attachment kinds from EmailAttachmentRegistry, stored since including terms of sale is the shopkeeper's choice
    #[ORM\Column(type: Types::JSON, options: ['default' => '[]'])]
    private array $attachments = [];

    #[ORM\OneToMany(mappedBy: 'emailTemplate', targetEntity: EmailBlock::class, cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['position' => \SortDirection::Ascending])]
    private Collection $blocks;

    public function __construct()
    {
        $this->blocks = new ArrayCollection();
    }

    public function __toString(): string
    {
        return null === $this->locale || '' === $this->locale ? (string) $this->name : $this->name . ' (' . $this->locale . ')';
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        $this->name = $name;

        return $this;
    }

    public function getLocale(): ?string
    {
        return $this->locale;
    }

    public function setLocale(string $locale): self
    {
        $this->locale = $locale;

        return $this;
    }

    public function isRestricted(): bool
    {
        return $this->restricted;
    }

    public function setRestricted(bool $restricted): self
    {
        $this->restricted = $restricted;

        return $this;
    }

    /** @return list<string> */
    public function getAttachments(): array
    {
        return array_values($this->attachments);
    }

    /** @param ?array<string> $attachments */
    public function setAttachments(?array $attachments): self
    {
        $this->attachments = array_values($attachments ?? []);

        return $this;
    }

    /** @return Collection<int, EmailBlock> */
    /**
     * @return list<string>
     */
    public function getSeededBlocks(): array
    {
        return $this->seededBlocks;
    }

    /**
     * @param list<string> $seededBlocks
     */
    public function setSeededBlocks(array $seededBlocks): self
    {
        $this->seededBlocks = array_values(array_unique($seededBlocks));

        return $this;
    }

    // Records that this template was offered that block once, so nothing offers it again
    public function markBlockSeeded(string $name): self
    {
        if (!in_array($name, $this->seededBlocks, true)) {
            $this->seededBlocks[] = $name;
        }

        return $this;
    }

    public function hasBlockBeenSeeded(string $name): bool
    {
        return in_array($name, $this->seededBlocks, true);
    }

    public function getBlocks(): Collection
    {
        return $this->blocks;
    }

    public function addBlock(EmailBlock $block): self
    {
        if (!$this->blocks->contains($block)) {
            $this->blocks->add($block);
            $block->setEmailTemplate($this);
        }

        return $this;
    }

    public function removeBlock(EmailBlock $block): self
    {
        if ($this->blocks->removeElement($block)) {
            if ($block->getEmailTemplate() === $this) {
                $block->setEmailTemplate(null);
            }
        }

        return $this;
    }
}
