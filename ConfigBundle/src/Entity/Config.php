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
use c975L\ConfigBundle\Repository\ConfigRepository;
use c975L\UiBundle\Validator\SafeUrl;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[ORM\Entity(repositoryClass: ConfigRepository::class)]
#[ORM\Table(name: 'site_config')]
#[UniqueEntity(fields: ['slug'], message: 'label.slug_exists')]
class Config
{
    public const TYPE_TEXT = 'text';
    public const TYPE_HTML = 'html';
    // Multi-line plain text, for a value ending up in a file where markup would be wrong (the free-form parts of robots.txt/humans.txt/llms.txt) - TYPE_HTML's rich editor would wrap it in tags
    public const TYPE_TEXTAREA = 'textarea';
    public const TYPE_BOOL = 'bool';
    public const TYPE_INT = 'int';
    public const TYPE_DATE = 'date';
    public const TYPE_JSON = 'json';
    public const TYPE_FONT = 'font';
    // Values checked against a fixed list are picked via "choices", since readers silently ignore anything else
    public const TYPE_CHOICE = 'choice';

    // Always offered alongside the custom fonts, and never needing a fallback suffix of its own
    public const GENERIC_FONT_FAMILIES = ['serif', 'sans-serif', 'monospace'];

    public const TYPES = [
        self::TYPE_TEXT,
        self::TYPE_HTML,
        self::TYPE_TEXTAREA,
        self::TYPE_BOOL,
        self::TYPE_INT,
        self::TYPE_DATE,
        self::TYPE_JSON,
        self::TYPE_FONT,
        self::TYPE_CHOICE,
    ];

    public const GROUP_SYSTEM = 'system';
    public const GROUP_GENERAL = 'general';
    public const GROUP_LEGAL = 'legal';
    public const GROUP_CREDITS = 'credits';
    public const GROUP_ANALYTICS = 'analytics';
    public const GROUP_BACKUP = 'backup';
    public const GROUP_EMAIL = 'email';
    public const GROUP_FORM = 'form';
    public const GROUP_SECURITY = 'security';
    public const GROUP_SHOP = 'shop';
    public const GROUP_PAYMENT = 'payment';
    public const GROUP_THEME = 'theme';
    public const GROUP_AI = 'ai';
    public const GROUP_MESSENGER = 'messenger';
    public const GROUP_SEO = 'seo';

    // The drawer the health check's own settings sit in, wherever they are declared from - SiteBundle files its PageSpeed key here
    public const GROUP_HEALTH_CHECK = 'health_check';

    // Only ConfigBundle's own drawers labelled, bundles reusing them or shipping "label.group_<slug>"
    public const GROUPS = [
        self::GROUP_SYSTEM,
        self::GROUP_GENERAL,
        self::GROUP_LEGAL,
        self::GROUP_CREDITS,
        self::GROUP_ANALYTICS,
        self::GROUP_BACKUP,
        self::GROUP_EMAIL,
        self::GROUP_FORM,
        self::GROUP_SECURITY,
        self::GROUP_SHOP,
        self::GROUP_PAYMENT,
        self::GROUP_THEME,
        self::GROUP_AI,
        self::GROUP_MESSENGER,
        self::GROUP_SEO,
        self::GROUP_HEALTH_CHECK,
    ];

    public const SEVERITY_DANGER = 'danger';
    public const SEVERITY_WARNING = 'warning';
    public const SEVERITY_INFO = 'info';

    public const SEVERITIES = [
        self::SEVERITY_DANGER,
        self::SEVERITY_WARNING,
        self::SEVERITY_INFO,
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    // Defaulted so a config built in code cannot fatal on access, NotBlank still rejecting empty ones
    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 100)]
    private string $label = '';

    #[ORM\Column(name: 'slug', length: 100, unique: true)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 100)]
    private string $slug;

    #[ORM\Column(type: Types::BOOLEAN, nullable: true)]
    #[Assert\Type(type: 'bool')]
    private ?bool $isSensitive = null;

    // Restricts the config (regardless of group) to ROLE_SUPER_ADMIN only, for secrets shared across an install (backup DB credentials, payment API keys...) that a regular site admin must never see
    #[ORM\Column(type: Types::BOOLEAN, nullable: true)]
    #[Assert\Type(type: 'bool')]
    private ?bool $isRestricted = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $value = null;

    #[ORM\Column(length: 20)]
    #[Assert\Choice(choices: self::TYPES)]
    #[Assert\Length(max: 20)]
    private string $kind = self::TYPE_TEXT;

    // The values a TYPE_CHOICE entry accepts, in the order the select offers them, declared by the bundle owning the entry - null for every other kind
    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $choices = null;

    // `group` is backticked as reserved SQL, and no Choice constraint since bundles name their own drawers
    #[ORM\Column(name: '`group`', length: 20, nullable: true)]
    #[Assert\Length(max: 20)]
    private ?string $group = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\Column(length: 20, nullable: true)]
    #[Assert\Choice(choices: self::SEVERITIES)]
    #[Assert\Length(max: 20)]
    private ?string $severity = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $creation = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $modification = null;

    // "SET NULL" since a setting outlives its last editor, whose account could otherwise not be deleted
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?UserInterface $user = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function setLabel(string $label): static
    {
        $this->label = $label;

        return $this;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    // 'site_config' translation key for the label, derived from the slug (searchable, mirrors description.xxx)
    public function getLabelTranslationKey(): string
    {
        return 'label.' . str_replace('-', '_', $this->slug);
    }

    public function setSlug(string $slug): static
    {
        $this->slug = $slug;

        return $this;
    }

    public function getIsSensitive(): ?bool
    {
        return $this->isSensitive;
    }

    public function setIsSensitive(?bool $isSensitive): static
    {
        $this->isSensitive = $isSensitive;

        return $this;
    }

    public function getIsRestricted(): ?bool
    {
        return $this->isRestricted;
    }

    public function setIsRestricted(?bool $isRestricted): static
    {
        $this->isRestricted = $isRestricted;

        return $this;
    }

    public function getValue(): ?string
    {
        return $this->value;
    }

    public function setValue(mixed $value): static
    {
        $this->value = match (true) {
            null === $value => null,
            is_bool($value) => $value ? 'true' : 'false',
            $value instanceof \DateTimeInterface => $value->format('Y-m-d'),
            default => (string) $value,
        };

        return $this;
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

    public function getChoices(): ?array
    {
        return $this->choices;
    }

    public function setChoices(?array $choices): static
    {
        // An empty list is stored as none at all: a "choice" kind declaring no value would otherwise render an empty select, which offers the admin nothing to pick and no way to keep what is already there
        $this->choices = [] === $choices ? null : $choices;

        return $this;
    }

    public function getGroup(): ?string
    {
        return $this->group;
    }

    public function setGroup(?string $group): static
    {
        $this->group = $group;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getSeverity(): ?string
    {
        return $this->severity;
    }

    public function setSeverity(?string $severity): static
    {
        $this->severity = $severity;

        return $this;
    }

    public function getCreation(): ?\DateTimeInterface
    {
        return $this->creation;
    }

    public function setCreation(\DateTimeInterface $creation): self
    {
        $this->creation = \DateTimeImmutable::createFromInterface($creation);

        return $this;
    }

    public function getModification(): ?\DateTimeInterface
    {
        return $this->modification;
    }

    public function setModification(\DateTimeInterface $modification): self
    {
        $this->modification = \DateTimeImmutable::createFromInterface($modification);

        return $this;
    }

    public function getUser(): ?UserInterface
    {
        return $this->user;
    }

    public function setUser(?UserInterface $user): static
    {
        $this->user = $user;

        return $this;
    }

    // Validates that a "json" kind config always holds valid JSON, since its value is edited as raw text
    #[Assert\Callback]
    public function validateJsonValue(ExecutionContextInterface $context): void
    {
        if (
            self::TYPE_JSON === $this->kind
            && null !== $this->value
            && '' !== $this->value
            && null === json_decode($this->value)
        ) {
            $context->buildViolation('label.invalid_json')
                ->atPath('value')
                ->addViolation();
        }
    }

    // Validates "choice" values, since readers silently fall back to a default on a typo
    #[Assert\Callback]
    public function validateChoiceValue(ExecutionContextInterface $context): void
    {
        if (
            self::TYPE_CHOICE !== $this->kind
            || null === $this->choices
            || null === $this->value
            || '' === $this->value
        ) {
            return;
        }

        if (!in_array($this->value, $this->choices, true)) {
            $context->buildViolation('label.invalid_choice')
                ->setParameter('%choices%', implode(', ', $this->choices))
                ->atPath('value')
                ->addViolation();
        }
    }

    // Settings named as urls are printed as links, "url-privacy-policy" even through |raw
    #[Assert\Callback]
    public function validateUrlValue(ExecutionContextInterface $context): void
    {
        if (1 !== preg_match(self::URL_SLUG_PATTERN, $this->slug)) {
            return;
        }

        $context->getValidator()->inContext($context)->atPath('value')->validate($this->value, new SafeUrl());
    }

    // Allows only CSS <color> characters, blocking ";", "{", "}" and quotes from site-theme.css
    private const string THEME_COLOR_PATTERN = '/^[#a-zA-Z0-9.,%()\s-]+$/';

    // Rejects hex without "#", which CSS silently drops, reading as a color rather than a mistake
    private const string THEME_COLOR_HEX_WITHOUT_HASH_PATTERN = '/^[0-9a-fA-F]{3,8}$/';

    // The settings whose value is an address
    private const string URL_SLUG_PATTERN = '/^url-|-url$/';

    // Theme slugs holding a CSS color value (as opposed to a font stack or the theme-mode choice)
    private const string THEME_COLOR_SLUG_PREFIX = 'theme-color-';

    // Validates any "theme-color-*" color, the prefix ThemeVariablesCssListener compiles, across groups
    #[Assert\Callback]
    public function validateThemeColorValue(ExecutionContextInterface $context): void
    {
        if (!str_starts_with($this->slug, self::THEME_COLOR_SLUG_PREFIX) || null === $this->value || '' === $this->value) {
            return;
        }

        if (
            1 !== preg_match(self::THEME_COLOR_PATTERN, $this->value)
            || 1 === preg_match(self::THEME_COLOR_HEX_WITHOUT_HASH_PATTERN, $this->value)
        ) {
            $context->buildViolation('label.invalid_theme_color')
                ->atPath('value')
                ->addViolation();
        }
    }
}
