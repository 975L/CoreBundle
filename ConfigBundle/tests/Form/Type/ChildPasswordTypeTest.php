<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Form\Type;

use c975L\ConfigBundle\Form\Type\ChildPasswordType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\Forms;
use Symfony\Component\Validator\Validation;

class ChildPasswordTypeTest extends TestCase
{
    // A capital, a lower case letter and a digit, typed twice the same, is kept
    public function testAStrongPasswordTypedTwiceIsValid(): void
    {
        $form = $this->submit('Dragon42', 'Dragon42');

        $this->assertTrue($form->isValid());
        $this->assertSame('Dragon42', $form->get('password')->getData());
    }

    // Too short, too long, missing a capital, a lower case letter or a digit, or empty: refused
    #[DataProvider('weakPasswords')]
    public function testAWeakPasswordIsRefused(string $password): void
    {
        $this->assertFalse($this->submit($password, $password)->isValid());
    }

    /** @return iterable<string, array{string}> */
    public static function weakPasswords(): iterable
    {
        yield 'empty' => [''];
        yield 'too short' => ['Drag42'];
        yield 'too long' => ['Dragon42' . str_repeat('a', ChildPasswordType::MAX_LENGTH)];
        yield 'no capital' => ['dragon42'];
        yield 'no lower case' => ['DRAGON42'];
        yield 'no digit' => ['Dragonfly'];
    }

    // Two different passwords are refused with their own message
    public function testTwoDifferentPasswordsAreRefused(): void
    {
        $form = $this->submit('Dragon42', 'Dragon43');

        $this->assertFalse($form->isValid());
        $this->assertSame('child.password_mismatch', $form->get('password')->getConfig()->getOption('invalid_message'));
    }

    // Both fields are filled by the screen's "suggest" button
    public function testBothFieldsAnswerTheSuggestButton(): void
    {
        $form = $this->form();

        $this->assertSame('password', $form->get('password')->get('first')->getConfig()->getOption('attr')['data-ui-suggest-key']);
        $this->assertSame('password', $form->get('password')->get('second')->getConfig()->getOption('attr')['data-ui-suggest-key']);
    }

    // The form, validated as a page would
    private function form(): FormInterface
    {
        return Forms::createFormFactoryBuilder()
            ->addExtension(new ValidatorExtension(Validation::createValidator()))
            ->getFormFactory()
            ->create(ChildPasswordType::class);
    }

    // The form submitted with those two passwords
    private function submit(string $first, string $second): FormInterface
    {
        $form = $this->form();
        $form->submit(['password' => ['first' => $first, 'second' => $second]]);

        return $form;
    }
}
