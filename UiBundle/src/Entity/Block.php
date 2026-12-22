<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Entity;

use c975L\UiBundle\Entity\Trait\UserTrait;
use c975L\UiBundle\Repository\BlockRepository;
use c975L\UiBundle\Validator\RequiredMedia;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: BlockRepository::class)]
#[ORM\Table(name: 'site_block')]
#[RequiredMedia]
class Block implements \Stringable
{
    use UserTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 50, nullable: true)]
    #[Assert\Length(max: 50)]
    private ?string $kind = null;

    #[ORM\Column(nullable: true)]
    private int $position = 0;

    #[ORM\Column(type: Types::JSON)]
    private array $data = [];

    // Entrance animation played once the block scrolls into view (see AnimationChoiceType)
    #[ORM\Column(length: 30, nullable: true)]
    #[Assert\Length(max: 30)]
    private ?string $animation = null;

    // Kept on the page, rendered nowhere: a block set aside to see the page without it, instead of being deleted and rebuilt (see block-hide.js and BlockExtension::renderBlock)
    #[ORM\Column(options: ['default' => false])]
    private bool $hidden = false;

    // Rendered from this moment on, nothing before it - a block written ahead of its day (see isShownAt and BlockCacheTagResolver, whose entries expire at the next switch)
    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $showFrom = null;

    // Rendered until this moment, nothing from it on
    #[ORM\Column(nullable: true)]
    #[Assert\GreaterThan(propertyPath: 'showFrom', message: 'text.block_show_until_after_from')]
    private ?\DateTimeImmutable $showUntil = null;

    #[ORM\OneToMany(mappedBy: 'block', targetEntity: Media::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['position' => \SortDirection::Ascending])]
    private Collection $medias;

    // Only set on a slot of a "container" kind (e.g. flex_columns) - see BlockRegistry::isContainer()
    #[ORM\ManyToOne(targetEntity: self::class, inversedBy: 'slots')]
    private ?self $parentBlock = null;

    // A container kind's own nested Block rows, each a full block (own kind/form/medias) - see BlockType::addSlotsSubForm()
    #[ORM\OneToMany(mappedBy: 'parentBlock', targetEntity: self::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['position' => \SortDirection::Ascending])]
    private Collection $slots;

    // Translated label of the kind, resolved by BlockLabelListener on postLoad (not persisted)
    private ?string $label = null;

    public function __construct()
    {
        $this->medias = new ArrayCollection();
        $this->slots = new ArrayCollection();
    }

    public function __toString(): string
    {
        $kindLabel = $this->label ?? ucfirst((string) $this->kind);

        $title = $this->data['title'] ?? null;
        if (is_string($title) && '' !== trim($title)) {
            return '(#' . $this->position . ') ' . $kindLabel . ' - ' . $title;
        }

        return '(#' . $this->position . ') ' . $kindLabel;
    }

    // Leaves "user" out of a serialized block: blocks go into the cache whole (see SiteBundle's MenuExtension, SocialBundle's ShareButtonsExtension), and serialize() initializes a lazy relation - which put the editor's User row in the cache, or threw an EntityNotFoundException on every page once that account was gone. Keyed on self::class, the class declaring the private property, so a site's subclass keeps it working; it comes back null, no cached rendering reading it
    /** @return array<string, mixed> */
    public function __serialize(): array
    {
        $data = (array) $this;
        unset($data["\0" . self::class . "\0user"]);

        return $data;
    }

    public function getLabel(): ?string
    {
        return $this->label;
    }

    public function setLabel(?string $label): self
    {
        $this->label = $label;

        return $this;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getKind(): ?string
    {
        return $this->kind;
    }

    public function setKind(?string $kind): self
    {
        $this->kind = $kind;

        return $this;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function setPosition(?int $position): self
    {
        $this->position = $position ?? 0;

        return $this;
    }

    public function getData(): array
    {
        return $this->data;
    }

    public function setData(array $data): self
    {
        $this->data = $data;

        return $this;
    }

    public function getAnimation(): ?string
    {
        return $this->animation;
    }

    public function setAnimation(?string $animation): self
    {
        $this->animation = $animation;

        return $this;
    }

    public function isHidden(): bool
    {
        return $this->hidden;
    }

    public function setHidden(?bool $hidden): self
    {
        $this->hidden = $hidden ?? false;

        return $this;
    }

    public function getShowFrom(): ?\DateTimeImmutable
    {
        return $this->showFrom;
    }

    public function setShowFrom(?\DateTimeImmutable $showFrom): self
    {
        $this->showFrom = $showFrom;

        return $this;
    }

    public function getShowUntil(): ?\DateTimeImmutable
    {
        return $this->showUntil;
    }

    public function setShowUntil(?\DateTimeImmutable $showUntil): self
    {
        $this->showUntil = $showUntil;

        return $this;
    }

    // Whether a visitor sees it at this moment: not set aside, and within its dates when it has some
    public function isShownAt(\DateTimeInterface $at): bool
    {
        return !$this->hidden
            && (null === $this->showFrom || $this->showFrom <= $at)
            && (null === $this->showUntil || $at < $this->showUntil);
    }

    // The next of its dates after this moment, when it appears or goes, null once none is left to come
    public function nextSwitchAfter(\DateTimeInterface $at): ?\DateTimeImmutable
    {
        $switches = array_filter([$this->showFrom, $this->showUntil], static fn (?\DateTimeImmutable $switch): bool => null !== $switch && $switch > $at);

        return [] === $switches ? null : min($switches);
    }

    /** @return Collection<int, Media> */
    public function getMedias(): Collection
    {
        return $this->medias;
    }

    /**
     * Twig alias: block.media still works.
     *
     * @return Collection<int, Media>
     */
    public function getMedia(): Collection
    {
        return $this->medias;
    }

    public function addMedia(Media $media): self
    {
        if (!$this->medias->contains($media)) {
            $this->medias->add($media);
            $media->setBlock($this);
        }

        return $this;
    }

    public function removeMedia(Media $media): self
    {
        if ($this->medias->removeElement($media)) {
            if ($media->getBlock() === $this) {
                $media->setBlock(null);
            }
        }

        return $this;
    }

    public function getParentBlock(): ?self
    {
        return $this->parentBlock;
    }

    public function setParentBlock(?self $parentBlock): self
    {
        $this->parentBlock = $parentBlock;

        return $this;
    }

    /** @return Collection<int, self> */
    public function getSlots(): Collection
    {
        return $this->slots;
    }

    public function addSlot(self $slot): self
    {
        if (!$this->slots->contains($slot)) {
            $this->slots->add($slot);
            $slot->setParentBlock($this);
        }

        return $this;
    }

    public function removeSlot(self $slot): self
    {
        if ($this->slots->removeElement($slot)) {
            if ($slot->getParentBlock() === $this) {
                $slot->setParentBlock(null);
            }
        }

        return $this;
    }

    public function reorderSlots(): void
    {
        $position = 0;
        foreach ($this->slots as $slot) {
            $slot->setPosition($position++);
        }
    }
}
