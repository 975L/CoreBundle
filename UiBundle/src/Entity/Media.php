<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Entity;

use c975L\UiBundle\Contract\DrawableMediaInterface;
use c975L\UiBundle\Contract\VichImageResizableInterface;
use c975L\UiBundle\Contract\VichMediaNamableInterface;
use c975L\UiBundle\Entity\Trait\UserTrait;
use c975L\UiBundle\Repository\MediaRepository;
use c975L\UiBundle\Validator\FixedIconFormat;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\Validator\Constraints as Assert;
use Vich\UploaderBundle\Mapping\Attribute as Vich;

#[ORM\Entity(repositoryClass: MediaRepository::class)]
#[ORM\Table(name: 'site_media')]
#[Vich\Uploadable]
#[FixedIconFormat]
class Media implements DrawableMediaInterface, VichImageResizableInterface, VichMediaNamableInterface
{
    use UserTrait;

    private const int IMAGE_WIDTH = 800;

    // Where a media reserved to members is moved, relative to the project root - the directory ShopBundle's paid downloads already live in, which the backup archives next to public/
    public const string MEMBERS_ONLY_DIRECTORY = 'private';

    // Site-wide graphics, not attached to a Block - fixed filename at the root of public/ (see getVichMediaPath), one row per role enforced at the application level (see isSingletonRole)
    public const ROLE_FAVICON = 'favicon';
    public const ROLE_APPLE_TOUCH_ICON = 'apple-touch-icon';
    // The icon an installed web app shows on a phone's home screen (see PwaController): Android wants 512px, far above the apple-touch-icon
    public const ROLE_APP_ICON = 'app-icon';
    public const ROLE_OG_IMAGE = 'og-image';
    public const ROLE_LOGO = 'logo';
    // Optional dark-mode logo, since black lettering vanishes on a dark navbar; without it the light one is used
    public const ROLE_LOGO_ON_DARK = 'logo-on-dark';

    // Two watermark signatures for light and dark corners, chosen by corner luminance; one alone is used everywhere
    public const ROLE_WATERMARK_ON_LIGHT = 'watermark-on-light';
    public const ROLE_WATERMARK_ON_DARK = 'watermark-on-dark';

    // Site-wide but repeatable role: several rows share it (e.g. a pool of images picked at random), each gets its own filename
    public const ROLE_ERROR_IMAGE = 'error-image';
    // The screens an installed web app shows in Android's install dialog (see PwaController), a phone in portrait read as "narrow"
    public const ROLE_APP_SCREENSHOT = 'app-screenshot';
    // Full-screen launch pictures for native apps, a pool where each upload has its own url
    public const ROLE_APP_OPENING = 'app-opening';

    private const array SINGLETON_ROLES = [
        self::ROLE_FAVICON,
        self::ROLE_APPLE_TOUCH_ICON,
        self::ROLE_APP_ICON,
        self::ROLE_OG_IMAGE,
        self::ROLE_LOGO,
        self::ROLE_LOGO_ON_DARK,
        self::ROLE_WATERMARK_ON_LIGHT,
        self::ROLE_WATERMARK_ON_DARK,
    ];

    // Roles with a fixed size and format: favicon .ico 48x48, apple-touch-icon .png as iOS ignores others
    private const array FIXED_ICON_SPECS = [
        self::ROLE_FAVICON => ['width' => 48, 'height' => 48, 'format' => 'ico'],
        self::ROLE_APPLE_TOUCH_ICON => ['width' => 114, 'height' => 114, 'format' => 'png'],
        self::ROLE_APP_ICON => ['width' => 512, 'height' => 512, 'format' => 'png'],
    ];

    // Roles resized to a max width (no square canvas, unlike FIXED_ICON_SPECS) instead of the default IMAGE_WIDTH
    private const array MAX_WIDTHS = [
        self::ROLE_LOGO => 600,
        self::ROLE_LOGO_ON_DARK => 600,
        // Full screen on a tablet in portrait, far wider than a block's picture
        self::ROLE_APP_OPENING => 1600,
    ];

    // Wider stored size for kinds cropped with object-fit:cover, as the default 800px pixelates on retina Hero
    private const array BLOCK_KIND_MAX_WIDTHS = [
        'hero' => 1200,
    ];

    // A block whose images open over the page at their own size (its "zoom" box ticked, a portfolio grid's): wide enough for a screenshot's text to stay readable there
    private const int ZOOM_WIDTH = 1600;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Block::class, inversedBy: 'medias')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'CASCADE')]
    private ?Block $block = null;

    // Singleton roles are kept to one row by the application, since repeatable roles rule out a unique constraint
    #[ORM\Column(length: 20, nullable: true)]
    #[Assert\Length(max: 20)]
    private ?string $role = null;

    #[Vich\UploadableField(
        mapping: 'block_media',
        fileNameProperty: 'filename',
        size: 'size',
        mimeType: 'mimeType'
    )]
    private ?File $file = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    private ?string $filename = null;

    #[ORM\Column(nullable: true)]
    private ?int $size = null;

    #[ORM\Column(length: 100, nullable: true)]
    #[Assert\Length(max: 100)]
    private ?string $mimeType = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\Column(nullable: true)]
    private int $position = 0;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    private ?string $alt = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    private ?string $label = null;

    // Admin short name slugified into the filename instead of "block-{kind}-{id}", unlike the display $label
    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    private ?string $name = null;

    #[ORM\Column(length: 20, nullable: true)]
    #[Assert\Length(max: 20)]
    private ?string $width = null;

    #[ORM\Column(length: 20, nullable: true)]
    #[Assert\Length(max: 20)]
    private ?string $height = null;

    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $cssClasses = null;

    #[ORM\Column(options: ['default' => false])]
    private bool $above = false;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    private ?string $credits = null;

    #[ORM\Column(options: ['default' => false])]
    private bool $rightsReserved = false;

    // Reserved to signed-in visitors: the file leaves public/ for MEMBERS_ONLY_DIRECTORY and is only ever served by MediaController, behind MediaVoter
    #[ORM\Column(options: ['default' => false])]
    private bool $membersOnly = false;

    // Per-media outbound link/caption pair, exposed by MediaUploadType's "portfolio_grid" context (see PortfolioGridType) - a project card's title reuses the existing $label field instead
    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    private ?string $url = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    // Translated texts and file laid over the media, unmapped so rendering never writes them to the row
    /** @var array<string, string|null>|null */
    private ?array $translated = null;

    // Transient PDF thumbnail from a Sync import, copied instead of rerunning Ghostscript, unavailable on some hosts
    private ?string $importedThumbnailPath = null;

    // Transient: an owned share image has role=null like library media, so its builder says so before upload
    private bool $ownedOgImage = false;

    // Leaves "user" out of cached media, as serializing would load the User row or throw once deleted
    /** @return array<string, mixed> */
    public function __serialize(): array
    {
        $data = (array) $this;
        unset($data["\0" . self::class . "\0user"]);

        return $data;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getBlock(): ?Block
    {
        return $this->block;
    }

    public function getRole(): ?string
    {
        return $this->role;
    }

    public function setRole(?string $role): self
    {
        $this->role = $role;

        return $this;
    }

    public function setBlock(?Block $block): self
    {
        $this->block = $block;

        return $this;
    }

    public function getFile(): ?File
    {
        return $this->file;
    }

    public function setFile(?File $file): void
    {
        $this->file = $file;
        if (null !== $file) {
            $this->updatedAt = new \DateTimeImmutable();
        }
    }

    // The language's own file when set, read by vich_uploader_asset() so templates follow automatically
    public function getFilename(): ?string
    {
        return $this->translated['filename'] ?? $this->filename;
    }

    public function setFilename(?string $filename): self
    {
        $this->filename = $filename;

        return $this;
    }

    public function getSize(): ?int
    {
        return $this->size;
    }

    public function setSize(?int $size): self
    {
        $this->size = $size;

        return $this;
    }

    public function getMimeType(): ?string
    {
        return $this->mimeType;
    }

    public function setMimeType(?string $mimeType): self
    {
        $this->mimeType = $mimeType;

        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?\DateTimeImmutable $updatedAt): self
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): self
    {
        $this->name = $name;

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

    public function getAlt(): ?string
    {
        return $this->translated['alt'] ?? $this->alt;
    }

    public function setAlt(?string $alt): self
    {
        $this->alt = $alt;

        return $this;
    }

    public function getLabel(): ?string
    {
        return $this->translated['label'] ?? $this->label;
    }

    public function setLabel(?string $label): self
    {
        $this->label = $label;

        return $this;
    }

    public function getWidth(): ?string
    {
        return $this->width;
    }

    public function setWidth(?string $width): self
    {
        $this->width = $width;

        return $this;
    }

    public function getHeight(): ?string
    {
        return $this->height;
    }

    public function setHeight(?string $height): self
    {
        $this->height = $height;

        return $this;
    }

    // Returns width/height only when a bare pixel count, else null, and also null while a translated file is shown
    public function getIntrinsicWidth(): ?int
    {
        return !isset($this->translated['filename']) && ctype_digit((string) $this->width) ? (int) $this->width : null;
    }

    public function getIntrinsicHeight(): ?int
    {
        return !isset($this->translated['filename']) && ctype_digit((string) $this->height) ? (int) $this->height : null;
    }

    public function getCssClasses(): array
    {
        return $this->cssClasses ?? [];
    }

    public function setCssClasses(?array $cssClasses): self
    {
        $this->cssClasses = $cssClasses;

        return $this;
    }

    public function isAbove(): bool
    {
        return $this->above;
    }

    public function setAbove(?bool $above): self
    {
        $this->above = $above ?? false;

        return $this;
    }

    public function getCredits(): ?string
    {
        return $this->credits;
    }

    public function setCredits(?string $credits): self
    {
        $this->credits = $credits;

        return $this;
    }

    public function isRightsReserved(): bool
    {
        return $this->rightsReserved;
    }

    public function setRightsReserved(?bool $rightsReserved): self
    {
        $this->rightsReserved = $rightsReserved ?? false;

        return $this;
    }

    // A PDF only: an image carries -thumb/-highres siblings a move would leave behind in public/, so the flag is ignored on any other file
    public function isMembersOnly(): bool
    {
        return $this->membersOnly && $this->isPdf();
    }

    public function setMembersOnly(?bool $membersOnly): self
    {
        $this->membersOnly = $membersOnly ?? false;

        return $this;
    }

    // Read off the stored name, as every other PDF lookup of this bundle is (see MediaRepository::findPdfs())
    public function isPdf(): bool
    {
        return str_ends_with(strtolower((string) $this->filename), '.pdf');
    }

    public function getUrl(): ?string
    {
        return $this->url;
    }

    public function setUrl(?string $url): self
    {
        $this->url = $url;

        return $this;
    }

    // Lays a language's texts over the media for this render only, called by MediaTranslator on the front only
    /** @param array<string, string|null> $values field => value */
    public function setTranslated(array $values): void
    {
        $this->translated = $values;
    }

    // The media's own text in the written language, offered for translation and to detect untouched fields
    public function getUntranslated(string $field): ?string
    {
        return match ($field) {
            'alt' => $this->alt,
            'label' => $this->label,
            'description' => $this->description,
            'filename' => $this->filename,
            default => null,
        };
    }

    public function getDescription(): ?string
    {
        return $this->translated['description'] ?? $this->description;
    }

    public function setDescription(?string $description): self
    {
        $this->description = $description;

        return $this;
    }

    public function getImportedThumbnailPath(): ?string
    {
        return $this->importedThumbnailPath;
    }

    public function setImportedThumbnailPath(?string $importedThumbnailPath): self
    {
        $this->importedThumbnailPath = $importedThumbnailPath;

        return $this;
    }

    public function getImageWidth(): int
    {
        // The site-wide default og-image - kept lighter than the 1200px social platforms often suggest, well above their minimum (~200px)
        if ($this->isOgImage()) {
            return 600;
        }

        if (null !== $this->role) {
            return self::MAX_WIDTHS[$this->role] ?? self::IMAGE_WIDTH;
        }

        // True only: a map block's "zoom" is its level, a number
        if (true === ($this->block?->getData()['zoom'] ?? null)) {
            return self::ZOOM_WIDTH;
        }

        return self::BLOCK_KIND_MAX_WIDTHS[$this->block?->getKind() ?? ''] ?? self::IMAGE_WIDTH;
    }

    // Non-null only for roles needing a fixed target size/format (see FIXED_ICON_SPECS)
    public function getFixedIconSpec(): ?array
    {
        return null !== $this->role ? (self::FIXED_ICON_SPECS[$this->role] ?? null) : null;
    }

    // Roles whose SVG upload is rasterized before being stored (see VichImageResizeListener): the fixed icons, and the og-image no social network reads as SVG
    public function rasterizesSvg(): bool
    {
        return null !== $this->getFixedIconSpec() || $this->isOgImage();
    }

    // The site-wide default og-image (role=og-image), or the share image a Page or a UrlMetadata owns alone once marked as such (see markAsOgImage()) - both get the og-image width and the SVG conversion
    public function isOgImage(): bool
    {
        return self::ROLE_OG_IMAGE === $this->role || $this->ownedOgImage;
    }

    // Called on the upload's way in only: the flag is not stored, a row read back from the database needing no conversion anymore
    public function markAsOgImage(): self
    {
        $this->ownedOgImage = true;

        return $this;
    }

    // Singleton roles (favicon, logo...) only, repeatable roles (error-image) share filename naming with block medias
    public function isSingletonRole(): bool
    {
        return in_array($this->role, self::SINGLETON_ROLES, true);
    }

    // Public SINGLETON_ROLES accessor, so MediaRepository::findBySingletonRoles() batches them in one query
    public static function getSingletonRoles(): array
    {
        return self::SINGLETON_ROLES;
    }

    // Same list read without a row in hand, for whoever needs a role's stored extension rather than an instance's - UiBackupPathProvider names the files to back up before any of them is loaded
    public static function getFixedIconSpecs(): array
    {
        return self::FIXED_ICON_SPECS;
    }

    public function getVichMediaPath(): string
    {
        // Singleton site-wide graphics live at the root of public/ under their own fixed name (see UiMediaNamer)
        if ($this->isSingletonRole()) {
            return $this->role;
        }

        // Repeatable site-wide role (e.g. error-image): several rows, each needs its own unique filename
        if (null !== $this->role) {
            return 'medias/site/' . $this->role;
        }

        // Not attached to a Block either (e.g. a Page's own og-image): still gets a unique, non-role name
        $block = $this->getBlock();
        if (null === $block) {
            return 'medias/site/media';
        }

        return 'medias/site/block-' . ($block->getKind() ?? 'unknown') . '-' . ($block->getId() ?? uniqid());
    }
}
