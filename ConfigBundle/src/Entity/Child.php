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
use c975L\ConfigBundle\Repository\ChildRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface as SecurityUserInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

// The profile of a child under 15, created by a parent from their account (the consent the law asks for below that age): a pseudo and a password chosen by the parent to sign in alone, no email, nothing else known of them; it goes with its parent's account (onDelete CASCADE) unless another parent the first one invited follows it too, who then takes it over (see ChildRepository::handOver())
#[ORM\Entity(repositoryClass: ChildRepository::class)]
#[ORM\Table(name: 'site_child_profile')]
#[UniqueEntity(fields: ['pseudo'], message: 'child.pseudo_taken')]
class Child implements SecurityUserInterface, PasswordAuthenticatedUserInterface, \Stringable
{
    public const string ROLE = 'ROLE_CHILD';

    // The youngest and the oldest a profile is made for, a teenager of 15 opening an account of their own
    public const int MIN_AGE = 6;
    public const int MAX_AGE = 14;

    // Lower case letters and digits in words joined by dashes, the profile's address in its parent's pages too
    public const string PSEUDO_PATTERN = '[a-z0-9]+(?:-[a-z0-9]+)*';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?UserInterface $parent = null;

    // The other parents following the profile, invited by one of its parents (see ChildInvitation): they see it and change its password as the first one does
    /** @var Collection<int, UserInterface> */
    #[ORM\ManyToMany(targetEntity: UserInterface::class)]
    #[ORM\JoinTable(name: 'site_child_profile_co_parent')]
    #[ORM\JoinColumn(name: 'child_id', onDelete: 'CASCADE')]
    #[ORM\InverseJoinColumn(name: 'user_id', onDelete: 'CASCADE')]
    private Collection $coParents;

    // What the child signs in with, never their name: lower case letters, digits and dashes
    #[ORM\Column(length: 30, unique: true)]
    #[Assert\NotBlank]
    #[Assert\Length(min: 3, max: 30)]
    #[Assert\Regex(pattern: '/^' . self::PSEUDO_PATTERN . '$/', message: 'child.pseudo_format')]
    private ?string $pseudo = null;

    #[ORM\Column]
    #[Assert\NotNull]
    private ?int $birthYear = null;

    // The password hashed, what the sign-in checks
    #[ORM\Column]
    #[Assert\Length(max: 255)]
    private ?string $code = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $creation = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $lastLogin = null;

    public function __construct()
    {
        $this->coParents = new ArrayCollection();
    }

    public function __toString(): string
    {
        return (string) $this->pseudo;
    }

    // A child is under 15 and old enough to read, counted on the year of birth alone
    #[Assert\Callback]
    public function validateAge(ExecutionContextInterface $context): void
    {
        $age = $this->getAge();
        if (null !== $age && ($age < self::MIN_AGE || $age > self::MAX_AGE + 1)) {
            $context->buildViolation('child.age_range')
                ->setParameters(['%min%' => (string) self::MIN_AGE, '%max%' => (string) self::MAX_AGE])
                ->atPath('birthYear')
                ->addViolation();
        }
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getParent(): ?UserInterface
    {
        return $this->parent;
    }

    public function setParent(UserInterface $parent): static
    {
        $this->parent = $parent;

        return $this;
    }

    /** @return Collection<int, UserInterface> */
    public function getCoParents(): Collection
    {
        return $this->coParents;
    }

    public function addCoParent(UserInterface $user): static
    {
        if ($user !== $this->parent && !$this->coParents->contains($user)) {
            $this->coParents->add($user);
        }

        return $this;
    }

    public function removeCoParent(UserInterface $user): static
    {
        $this->coParents->removeElement($user);

        return $this;
    }

    // Whether the account is one of the profile's parents, the first one or another
    public function hasParent(UserInterface $user): bool
    {
        return $user === $this->parent || $this->coParents->contains($user);
    }

    // Every parent following the profile, the first one first
    /** @return list<UserInterface> */
    public function getParents(): array
    {
        return array_values(array_filter([$this->parent, ...$this->coParents->toArray()]));
    }

    public function getPseudo(): ?string
    {
        return $this->pseudo;
    }

    public function setPseudo(?string $pseudo): static
    {
        $this->pseudo = null === $pseudo ? null : mb_strtolower(trim($pseudo));

        return $this;
    }

    public function getBirthYear(): ?int
    {
        return $this->birthYear;
    }

    public function setBirthYear(?int $birthYear): static
    {
        $this->birthYear = $birthYear;

        return $this;
    }

    // The age the child reaches this year, null while the year of birth is unknown
    public function getAge(): ?int
    {
        return null === $this->birthYear ? null : (int) date('Y') - $this->birthYear;
    }

    public function getPassword(): ?string
    {
        return $this->code;
    }

    public function setCode(string $hashedCode): static
    {
        $this->code = $hashedCode;

        return $this;
    }

    public function getCreation(): ?\DateTimeImmutable
    {
        return $this->creation;
    }

    public function setCreation(\DateTimeImmutable $creation): static
    {
        $this->creation = $creation;

        return $this;
    }

    public function getLastLogin(): ?\DateTimeImmutable
    {
        return $this->lastLogin;
    }

    public function setLastLogin(?\DateTimeImmutable $lastLogin): static
    {
        $this->lastLogin = $lastLogin;

        return $this;
    }

    public function getUserIdentifier(): string
    {
        return (string) $this->pseudo;
    }

    /** @return list<string> */
    public function getRoles(): array
    {
        return [self::ROLE];
    }

    // A hash of the password's hash in the session only, so that a password changed by the parent signs the child out of their other devices; the parents are left out, the provider reloading the profile on each request
    /** @return array<string, mixed> */
    public function __serialize(): array
    {
        $data = (array) $this;
        $data["\0" . self::class . "\0code"] = hash('crc32c', (string) $this->code);
        unset($data["\0" . self::class . "\0parent"], $data["\0" . self::class . "\0coParents"]);

        return $data;
    }
}
