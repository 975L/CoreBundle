<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Entity;

use c975L\ConfigBundle\Entity\Child;
use c975L\ConfigBundle\Entity\ChildInvitation;
use c975L\ConfigBundle\Tests\Fixtures\UserStub;
use PHPUnit\Framework\TestCase;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\ConstraintValidatorFactory;
use Symfony\Component\Validator\ConstraintValidatorInterface;
use Symfony\Component\Validator\Validation;

class ChildTest extends TestCase
{
    // Every parent following the profile, the first one first, never twice
    public function testParents(): void
    {
        $first = new UserStub();
        $second = new UserStub();
        $child = new Child()->setParent($first)->addCoParent($first)->addCoParent($second)->addCoParent($second);

        $this->assertSame([$first, $second], $child->getParents());
        $this->assertTrue($child->hasParent($second));
        $this->assertFalse($child->removeCoParent($second)->hasParent($second));
    }

    // The pseudo kept lower case and trimmed, the identifier the child signs in with
    public function testPseudo(): void
    {
        $child = new Child()->setPseudo(' Item-1 ');

        $this->assertSame('item-1', $child->getUserIdentifier());
        $this->assertSame([Child::ROLE], $child->getRoles());
    }

    // A child under 15 and old enough to read, counted on the year of birth
    public function testAgeRange(): void
    {
        $validator = Validation::createValidatorBuilder()->enableAttributeMapping()->setConstraintValidatorFactory(new ChildTestValidatorFactory())->getValidator();
        $year = (int) date('Y');

        $this->assertSame(9, new Child()->setBirthYear($year - 9)->getAge());
        $this->assertNull(new Child()->getAge());
        $this->assertSame([], $this->ageViolations($validator->validate(new Child()->setBirthYear($year - Child::MIN_AGE))));
        $this->assertSame(['child.age_range'], $this->ageViolations($validator->validate(new Child()->setBirthYear($year - Child::MIN_AGE + 1))));
        $this->assertSame(['child.age_range'], $this->ageViolations($validator->validate(new Child()->setBirthYear($year - Child::MAX_AGE - 2))));
    }

    // The session holds a hash of the password's hash, never the parents
    public function testSerializedProfile(): void
    {
        $child = new Child()->setParent(new UserStub())->setCode('secret-hash');
        $data = $child->__serialize();

        $this->assertSame(hash('crc32c', 'secret-hash'), $data["\0" . Child::class . "\0code"]);
        $this->assertArrayNotHasKey("\0" . Child::class . "\0parent", $data);
        $this->assertArrayNotHasKey("\0" . Child::class . "\0coParents", $data);
    }

    // An invitation is followed until it expires, its address kept lower case
    public function testInvitation(): void
    {
        $invitation = new ChildInvitation()->setEmail(' Parent@Example.com ')->setExpiresAt(new \DateTimeImmutable('+1 day'));

        $this->assertSame('parent@example.com', $invitation->getEmail());
        $this->assertTrue($invitation->isValid());
        $this->assertFalse($invitation->isValid(new \DateTimeImmutable('+2 days')));
        $this->assertFalse(new ChildInvitation()->isValid());
    }

    // The messages of the year of birth only
    /** @return list<string> */
    private function ageViolations(iterable $violations): array
    {
        $messages = [];
        foreach ($violations as $violation) {
            if ('birthYear' === $violation->getPropertyPath() && 'child.age_range' === $violation->getMessageTemplate()) {
                $messages[] = $violation->getMessageTemplate();
            }
        }

        return $messages;
    }
}

// The validators of the entity's own constraints, the pseudo's uniqueness left to the database it needs
class ChildTestValidatorFactory extends ConstraintValidatorFactory
{
    public function getInstance(Constraint $constraint): ConstraintValidatorInterface
    {
        if ($constraint instanceof UniqueEntity) {
            return new class extends ConstraintValidator {
                public function validate(mixed $value, Constraint $constraint): void
                {
                }
            };
        }

        return parent::getInstance($constraint);
    }
}
