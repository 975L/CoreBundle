<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Form;

use c975L\UiBundle\Entity\Review;
use c975L\UiBundle\Service\ReviewFormSeeder;
use c975L\UiBundle\Service\ReviewService;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Collection;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\Optional;

use function Symfony\Component\Translation\t;

// Review form: the seeded "review" Form plus a score out of five, lengths checked here since imports follow their own rules
class ReviewType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        // Optional score so no one must invent one, out of five like imported reviews whatever ui-rating-scale says
        $builder->add('rating', ChoiceType::class, [
            'label' => t('label.review_form_rating', [], 'ui'),
            'choices' => array_combine(range(1, Review::SCALE), range(1, Review::SCALE)),
            'placeholder' => t('label.review_form_rating_none', [], 'ui'),
            'required' => false,
            // Radios drawn as the stars of the published review, clearer than a select of five numbers
            'expanded' => true,
            'block_prefix' => 'c975l_ui_review_rating',
            // Above the fields the administrator words, whatever they add
            'priority' => 1,
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        // The columns' own lengths, each error shown under its field
        $resolver->setDefaults([
            'constraints' => [new Collection(
                fields: [
                    ReviewFormSeeder::NAME_FIELD => new Optional(new Length(max: 255)),
                    ReviewFormSeeder::EMAIL_FIELD => new Optional(new Length(max: 255)),
                    ReviewFormSeeder::COMMENT_FIELD => new Optional(new Length(max: ReviewService::MAX_COMMENT_LENGTH)),
                ],
                allowExtraFields: true,
                allowMissingFields: true,
            )],
        ]);
    }

    public function getParent(): string
    {
        return FormSubmissionType::class;
    }
}
