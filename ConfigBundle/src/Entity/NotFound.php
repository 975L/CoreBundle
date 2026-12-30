<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Entity;

use c975L\ConfigBundle\Repository\NotFoundRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

// One 404 per path, only with a Referer, so scanners are excluded and real broken links remain
#[ORM\Entity(repositoryClass: NotFoundRepository::class)]
#[ORM\Table(name: NotFound::TABLE)]
#[ORM\Index(name: 'idx_not_found_last_seen', columns: ['last_seen'])]
class NotFound implements \Stringable
{
    // Table name defined here since plain SQL in NotFoundRepository::record() would miss a rename
    public const string TABLE = 'site_not_found';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    // Path without query string so tracking variants are one row, unique so growth follows distinct urls
    #[ORM\Column(length: 255, unique: true)]
    #[Assert\Length(max: 255)]
    private ?string $path = null;

    // The last referer seen, not the first: a link fixed on one page and still live on another has the page still carrying it as the one worth opening
    #[ORM\Column(length: 255)]
    #[Assert\Length(max: 255)]
    private ?string $referer = null;

    // Whether the last referer is this site, telling own broken links from others' stale ones
    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => false])]
    private bool $internal = false;

    #[ORM\Column(options: ['default' => 1])]
    private int $hits = 1;

    #[ORM\Column(name: 'first_seen', type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $firstSeen = null;

    #[ORM\Column(name: 'last_seen', type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $lastSeen = null;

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

    public function setPath(string $path): self
    {
        $this->path = $path;

        return $this;
    }

    public function getReferer(): ?string
    {
        return $this->referer;
    }

    public function setReferer(string $referer): self
    {
        $this->referer = $referer;

        return $this;
    }

    public function isInternal(): bool
    {
        return $this->internal;
    }

    public function setInternal(bool $internal): self
    {
        $this->internal = $internal;

        return $this;
    }

    public function getHits(): int
    {
        return $this->hits;
    }

    public function setHits(int $hits): self
    {
        $this->hits = $hits;

        return $this;
    }

    public function getFirstSeen(): ?\DateTimeInterface
    {
        return $this->firstSeen;
    }

    public function setFirstSeen(\DateTimeInterface $firstSeen): self
    {
        $this->firstSeen = \DateTimeImmutable::createFromInterface($firstSeen);

        return $this;
    }

    public function getLastSeen(): ?\DateTimeInterface
    {
        return $this->lastSeen;
    }

    public function setLastSeen(\DateTimeInterface $lastSeen): self
    {
        $this->lastSeen = \DateTimeImmutable::createFromInterface($lastSeen);

        return $this;
    }
}
