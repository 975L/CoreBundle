<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Form;

use c975L\UiBundle\Form\FormSubmissionType;
use c975L\UiBundle\Form\ReviewType;
use c975L\UiBundle\Service\ReviewFormSeeder;
use c975L\UiBundle\Service\ReviewService;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Collection;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\Optional;

// What a visitor fills to leave a review: the seeded form's fields, plus the score this type adds
class ReviewTypeTest extends TestCase
{
    // The fields, honeypot and captcha are the seeded form's, drawn by the type every editable form goes through
    public function testTheFieldsAreThoseOfTheEditableForm(): void
    {
        $this->assertSame(FormSubmissionType::class, new ReviewType()->getParent());
    }

    // Someone who wants to say something without scoring anything is still leaving a review, and forcing a number would make them invent one
    public function testTheScoreIsOptionalAndOffersToLeaveNone(): void
    {
        $rating = $this->rating();

        $this->assertSame(ChoiceType::class, $rating['type']);
        $this->assertFalse($rating['options']['required']);
        $this->assertArrayHasKey('placeholder', $rating['options']);
    }

    // Out of five and not on the site's ui-rating-scale, which belongs to the ratings, and above whatever field the administrator adds
    public function testTheScoreIsOfferedOutOfFiveFirst(): void
    {
        $rating = $this->rating();

        $this->assertSame([1 => 1, 2 => 2, 3 => 3, 4 => 4, 5 => 5], $rating['options']['choices']);
        $this->assertSame(1, $rating['options']['priority']);
    }

    // A paste of a whole novel is refused before it reaches the database, the column being a TEXT and the limit therefore ours to set
    public function testTheTextIsBoundedByWhatTheServiceStates(): void
    {
        $resolver = new OptionsResolver();
        new ReviewType()->configureOptions($resolver);
        $collection = $resolver->resolve()['constraints'][0];

        $this->assertInstanceOf(Collection::class, $collection);
        $comment = $collection->fields[ReviewFormSeeder::COMMENT_FIELD];
        $this->assertInstanceOf(Optional::class, $comment);
        $this->assertInstanceOf(Length::class, $comment->constraints[0]);
        $this->assertSame(ReviewService::MAX_COMMENT_LENGTH, $comment->constraints[0]->max);
    }

    /** @return array{type: ?string, options: array<string, mixed>} */
    private function rating(): array
    {
        $added = [];
        $builder = $this->createStub(FormBuilderInterface::class);
        $builder->method('add')->willReturnCallback(function (string $name, ?string $type = null, array $options = []) use (&$added, $builder) {
            $added[$name] = ['type' => $type, 'options' => $options];

            return $builder;
        });

        new ReviewType()->buildForm($builder, []);

        return $added['rating'];
    }
}
