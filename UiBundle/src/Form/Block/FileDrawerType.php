<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Form\Block;

use c975L\UiBundle\Service\BlockAnchorSlugger;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

// The drawer game: files sorted by name as a computer sorts them, and one file to rename so that it jumps to its place, its date written YYYY-MM-DD at the head of the name
class FileDrawerType extends AbstractType
{
    use HasAnchorFieldTrait;

    public function __construct(private readonly BlockAnchorSlugger $anchorSlugger)
    {
    }

    // The name to rename keeps an extension, which the game checks is kept, and the date is the one the new name has to start with
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $this->addAnchorField($builder, $this->anchorSlugger);

        $builder
            ->add('title', TextType::class, [
                'label' => 'label.title',
                'required' => false,
                'attr' => ['maxlength' => 80],
                'constraints' => [new Assert\Length(max: 80)],
            ])
            ->add('instructions', TextareaType::class, [
                'label' => 'label.file_drawer_instructions',
                'attr' => ['rows' => 3, 'maxlength' => 400],
                'constraints' => [new Assert\NotBlank(), new Assert\Length(max: 400)],
            ])
            ->add('files', TextareaType::class, [
                'label' => 'label.file_drawer_files',
                'help' => 'label.file_drawer_files_help',
                'attr' => ['rows' => 6, 'maxlength' => 1000],
                'constraints' => [new Assert\NotBlank(), new Assert\Length(max: 1000)],
            ])
            ->add('name', TextType::class, [
                'label' => 'label.file_drawer_name',
                'help' => 'label.file_drawer_name_help',
                'attr' => ['maxlength' => 80],
                'constraints' => [new Assert\NotBlank(), new Assert\Length(max: 80), new Assert\Regex('/\.[A-Za-z0-9]+$/')],
            ])
            ->add('date', TextType::class, [
                'label' => 'label.file_drawer_date',
                'help' => 'label.file_drawer_date_help',
                'attr' => ['placeholder' => 'label.file_drawer_date_placeholder', 'maxlength' => 10],
                'constraints' => [new Assert\NotBlank(), new Assert\Regex('/^\d{4}-\d{2}-\d{2}$/')],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => null,
            'translation_domain' => 'ui',
        ]);
    }
}
