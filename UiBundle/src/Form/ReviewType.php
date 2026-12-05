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

// What a visitor fills to leave a review: the seeded "review" Form (see ReviewFormSeeder), its fields, honeypot and captcha drawn by FormSubmissionType, plus the score out of five this type adds. The lengths are checked here rather than on the entity: the same rows are also written by an import, where a platform's own idea of a valid review is the one that applies
class ReviewType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        // Optional on purpose: someone who wants to say something without scoring anything is still leaving a review, and forcing a number would make them invent one. Out of five and not on the site's ui-rating-scale: that setting is the ratings' own, and a review shown beside an imported one has to be read on the same scale as it (see Review::SCALE)
        $builder->add('rating', ChoiceType::class, [
            'label' => t('label.review_form_rating', [], 'ui'),
            'choices' => array_combine(range(1, Review::SCALE), range(1, Review::SCALE)),
            'placeholder' => t('label.review_form_rating_none', [], 'ui'),
            'required' => false,
            // Radios rather than a select, drawn as the very stars the published review will show (see form/review_rating_theme.html.twig): what is being asked for is a score out of five, and a drop-down list of five numbers says that less well than five stars do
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
