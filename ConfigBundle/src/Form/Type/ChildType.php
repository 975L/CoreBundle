<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Form\Type;

use c975L\ConfigBundle\Entity\Child;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

// The profile a parent creates for a child: a pseudo, the year of birth among the ages a profile is made for, and the password the child signs in with (see ChildPasswordType)
class ChildType extends AbstractType
{
    // The years offered are those of the ages a profile is made for, the entity refusing any other one posted
    #[\Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $year = (int) date('Y');
        $years = range($year - Child::MIN_AGE, $year - Child::MAX_AGE);

        $builder
            ->add('pseudo', TextType::class, [
                'label' => 'label.child_pseudo',
                'help' => 'help.child_pseudo',
                'attr' => ['autocapitalize' => 'none', 'spellcheck' => 'false', 'maxlength' => 30, 'data-ui-suggest-key' => 'pseudo'],
            ])
            ->add('birthYear', ChoiceType::class, [
                'label' => 'label.child_birth_year',
                'choices' => array_combine(array_map(strval(...), $years), $years),
                'placeholder' => '',
            ])
            ->add('password', ChildPasswordType::class, ['label' => false, 'mapped' => false]);
    }

    #[\Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Child::class,
            'translation_domain' => 'config',
        ]);
    }
}
