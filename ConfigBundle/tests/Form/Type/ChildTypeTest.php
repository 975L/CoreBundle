<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Form\Type;

use c975L\ConfigBundle\Entity\Child;
use c975L\ConfigBundle\Form\Type\ChildPasswordType;
use c975L\ConfigBundle\Form\Type\ChildType;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\Forms;
use Symfony\Component\Validator\Validation;

class ChildTypeTest extends TestCase
{
    // The years offered are those of the ages a profile is made for, the youngest first
    public function testOffersTheYearsOfTheAgesAProfileIsMadeFor(): void
    {
        $year = (int) date('Y');
        $choices = $this->form()->get('birthYear')->getConfig()->getOption('choices');

        $this->assertSame($year - Child::MIN_AGE, reset($choices));
        $this->assertSame($year - Child::MAX_AGE, end($choices));
        $this->assertCount(Child::MAX_AGE - Child::MIN_AGE + 1, $choices);
    }

    // The pseudo answers the "suggest" button, the password is the child's own type and is never written to the entity
    public function testPseudoIsSuggestedAndThePasswordIsNotMapped(): void
    {
        $form = $this->form();

        $this->assertSame('pseudo', $form->get('pseudo')->getConfig()->getOption('attr')['data-ui-suggest-key']);
        $this->assertInstanceOf(ChildPasswordType::class, $form->get('password')->getConfig()->getType()->getInnerType());
        $this->assertFalse($form->get('password')->getConfig()->getOption('mapped'));
    }

    // A pseudo and a year typed are written to the profile
    public function testSubmittedValuesReachTheProfile(): void
    {
        $child = new Child();
        $year = (int) date('Y') - Child::MIN_AGE;
        $form = $this->form($child);
        $form->submit(['pseudo' => 'item-1', 'birthYear' => (string) $year, 'password' => ['password' => ['first' => 'Dragon42', 'second' => 'Dragon42']]]);

        $this->assertSame('item-1', $child->getPseudo());
        $this->assertSame($year, $child->getBirthYear());
    }

    // The form over that profile, its password rules read by the validator a page has
    private function form(?Child $child = null): FormInterface
    {
        return Forms::createFormFactoryBuilder()
            ->addExtension(new ValidatorExtension(Validation::createValidator()))
            ->getFormFactory()
            ->create(ChildType::class, $child ?? new Child());
    }
}
