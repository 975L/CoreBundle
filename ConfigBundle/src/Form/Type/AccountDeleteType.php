<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Form\Type;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Security\Core\Validator\Constraints\UserPassword;
use Symfony\Component\Validator\Constraints\Callback;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

// The confirmation of AccountDeleteController: the account's own address typed again, and its current password unless the session came through Google or Apple
class AccountDeleteType extends AbstractType
{
    // The address of the account being deleted, then its current password when the session knows one, as the other forms of the member's page ask it
    #[\Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $expectedEmail = $options['expected_email'];

        $builder->add('email', EmailType::class, [
            'label' => 'label.account_delete_email',
            'translation_domain' => 'config',
            'attr' => ['autocomplete' => 'off'],
            'constraints' => [
                new NotBlank(),
                new Callback(static function (mixed $value, ExecutionContextInterface $context) use ($expectedEmail): void {
                    // Trimmed and case-insensitive: a capital typed on a phone is not a reason to refuse
                    if (null !== $value && 0 !== strcasecmp(trim((string) $value), $expectedEmail)) {
                        $context->buildViolation('text.account_delete_email_mismatch')->addViolation();
                    }
                }),
            ],
        ]);

        // Not asked of a session opened through Google or Apple, whose account holds a password nobody knows. "new-password" so Chrome leaves it empty, as on the other forms
        if ($options['ask_password']) {
            $builder->add('currentPassword', PasswordType::class, [
                'label' => 'label.current_password',
                'translation_domain' => 'config',
                'mapped' => false,
                'attr' => ['autocomplete' => 'new-password'],
                'constraints' => [
                    new NotBlank(message: 'text.password_required'),
                    new UserPassword(message: 'text.current_password_wrong'),
                ],
            ]);
        }
    }

    // The address to type is required, the form meaning nothing without it; the password is asked by whoever knows how the session was opened
    #[\Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setRequired('expected_email');
        $resolver->setAllowedTypes('expected_email', 'string');
        $resolver->setDefault('ask_password', false);
        $resolver->setAllowedTypes('ask_password', 'bool');
    }
}
