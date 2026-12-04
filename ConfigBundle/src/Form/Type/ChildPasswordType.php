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
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

// The password a child signs in with, chosen by their parent and typed twice; hashed before it is kept, never read again. Both fields are filled by the "suggest" button of the screen (data-ui-suggest-key)
class ChildPasswordType extends AbstractType
{
    public const int MIN_LENGTH = 8;

    public const int MAX_LENGTH = 64;

    // A capital, a lower case letter and a digit, what a child can remember and a guess cannot
    #[\Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $attr = ['autocomplete' => 'new-password', 'maxlength' => self::MAX_LENGTH, 'data-ui-suggest-key' => 'password'];

        $builder->add('password', RepeatedType::class, [
            'type' => PasswordType::class,
            'first_options' => ['label' => 'label.child_password', 'help' => 'help.child_password', 'attr' => $attr],
            'second_options' => ['label' => 'label.child_password_repeat', 'attr' => $attr],
            'invalid_message' => 'child.password_mismatch',
            'constraints' => [
                new Assert\NotBlank(),
                new Assert\Length(min: self::MIN_LENGTH, max: self::MAX_LENGTH),
                new Assert\Regex(pattern: '/^(?=.*\p{Lu})(?=.*\p{Ll})(?=.*\d)/u', message: 'child.password_strength'),
            ],
        ]);
    }

    #[\Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['translation_domain' => 'config']);
    }
}
