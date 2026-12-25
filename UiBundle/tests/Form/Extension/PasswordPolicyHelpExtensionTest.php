<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Form\Extension;

use c975L\UiBundle\Form\Extension\PasswordPolicyHelpExtension;
use c975L\UiBundle\Validator\Constraints\PasswordPolicy;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\Forms;
use Symfony\Component\Form\FormView;
use Symfony\Component\Translation\Loader\ArrayLoader;
use Symfony\Component\Translation\Translator;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Validation;

class PasswordPolicyHelpExtensionTest extends TestCase
{
    // Under the first of the two fields only, whether the form translates its labels or not
    public function testTheRuleIsSaidUnderANewPassword(): void
    {
        foreach ([false, 'config'] as $domain) {
            $view = $this->view(RepeatedType::class, [
                'type' => PasswordType::class,
                'first_options' => ['translation_domain' => $domain, 'constraints' => [new NotBlank(), new PasswordPolicy()]],
            ]);

            $this->assertSame('The rule', $view['first']->vars['help']);
            $this->assertNull($view['second']->vars['help']);
        }
    }

    // A login or a current password has no rule to announce
    public function testAPasswordWithoutThePolicyIsLeftAlone(): void
    {
        $this->assertNull($this->view(PasswordType::class, ['constraints' => [new NotBlank()]])->vars['help']);
    }

    public function testAHelpGivenByTheFormIsKept(): void
    {
        $view = $this->view(PasswordType::class, ['help' => 'Its own', 'constraints' => [new PasswordPolicy()]]);

        $this->assertSame('Its own', $view->vars['help']);
    }

    // The view of one field, built as an application does
    private function view(string $type, array $options): FormView
    {
        $translator = new Translator('en');
        $translator->addLoader('array', new ArrayLoader());
        $translator->addResource('array', ['text.password_help' => 'The rule'], 'en', 'ui');

        return Forms::createFormFactoryBuilder()
            ->addExtension(new ValidatorExtension(Validation::createValidator()))
            ->addTypeExtension(new PasswordPolicyHelpExtension($translator))
            ->getFormFactory()
            ->create($type, null, $options)
            ->createView();
    }
}
