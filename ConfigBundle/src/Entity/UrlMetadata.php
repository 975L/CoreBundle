<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Entity;

use c975L\ConfigBundle\Repository\UrlMetadataRepository;
use c975L\UiBundle\Entity\Media;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

// Metadata for urls with no entity of their own, keyed by path since one route serves many pages
#[ORM\Entity(repositoryClass: UrlMetadataRepository::class)]
#[ORM\Table(name: 'site_url_metadata')]
#[UniqueEntity('path')]
class UrlMetadata implements \Stringable
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255, unique: true)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    private ?string $path = null;

    // Nullable so an unwritten title falls back on the template rather than forcing an empty <title>
    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    private ?string $title = null;

    // The name Page's own column goes by, and the one both layouts read - so the same text feeds the meta description, og:description, and the url's line in llms.txt through its sitemap provider
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $summarySocialNetwork = null;

    // Falls back to the site-wide default og-image when not set, exactly as a Page's does (see MediaExtension::getSiteMedia). cascade: remove - this Media belongs to this url alone and is not shared
    #[ORM\ManyToOne(targetEntity: Media::class, cascade: ['persist', 'remove'])]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Media $ogImage = null;

    public function __toString(): string
    {
        return $this->path ?? '';
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPath(): ?string
    {
        return $this->path;
    }

    // Normalised like Redirect::setFromPath(), leading slash and no trailing one except "/", as canonical_url() does
    public function setPath(string $path): self
    {
        $this->path = '/' . trim($path, '/');

        return $this;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(?string $title): self
    {
        $this->title = $title;

        return $this;
    }

    public function getSummarySocialNetwork(): ?string
    {
        return $this->summarySocialNetwork;
    }

    public function setSummarySocialNetwork(?string $summarySocialNetwork): self
    {
        $this->summarySocialNetwork = $summarySocialNetwork;

        return $this;
    }

    public function getOgImage(): ?Media
    {
        return $this->ogImage;
    }

    public function setOgImage(?Media $ogImage): self
    {
        $this->ogImage = $ogImage;

        return $this;
    }
}
