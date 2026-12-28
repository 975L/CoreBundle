<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Form;

use c975L\UiBundle\Entity\Media;
use c975L\UiBundle\Form\MediaTranslationType;
use c975L\UiBundle\Service\MediaTranslator;
use c975L\UiBundle\Validator\AllowedUploadExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\Forms;
use Symfony\Component\OptionsResolver\Exception\MissingOptionsException;
use Symfony\Component\Validator\Validation;

// The three texts of one media, on a real form rather than a builder stub: what the screen opens on, and what comes back from it
class MediaTranslationTypeTest extends TestCase
{
    // Only the fields the media says something in, each opening on the language's text or on the source between brackets
    public function testTheScreenOffersOnlyWhatTheMediaSays(): void
    {
        $form = $this->createForm(
            $this->createMedia('La boutique de démonstration', 'Un catalogue et ses filtres.', null),
            ['label' => 'La tienda de demostración', 'description' => '[Un catalogue et ses filtres.]', 'alt' => null],
        );

        $this->assertTrue($form->has('label'));
        $this->assertTrue($form->has('description'));
        $this->assertFalse($form->has('alt'), 'A media saying nothing in a field has no msgid to offer a language.');
        $this->assertSame('La tienda de demostración', $form->get('label')->getViewData());
        $this->assertSame('[Un catalogue et ses filtres.]', $form->get('description')->getViewData());
    }

    // The text being translated is put under the box it is translated into, as a landmark
    public function testEachFieldCarriesTheSourceAsItsHelp(): void
    {
        $form = $this->createForm($this->createMedia('La boutique de démonstration', null, null), ['label' => null]);

        $this->assertSame('La boutique de démonstration', $form->get('label')->createView()->vars['help']);
    }

    // What comes back is the three texts as an array, which BlockType hands to MediaTranslator::stage()
    public function testWhatComesBackIsWhatTheEditorWrote(): void
    {
        $form = $this->createForm(
            $this->createMedia('La boutique de démonstration', 'Un catalogue et ses filtres.', null),
            ['label' => '[La boutique de démonstration]', 'description' => '[Un catalogue et ses filtres.]'],
        );

        $form->submit(['label' => 'La tienda de demostración', 'description' => '[Un catalogue et ses filtres.]']);

        $this->assertTrue($form->isSynchronized());
        $this->assertSame(
            ['label' => 'La tienda de demostración', 'description' => '[Un catalogue et ses filtres.]'],
            $form->getData(),
        );
    }

    // A share image's own file is never converted the way its main form converts it: the type itself turns away an SVG or a file too heavy to be read
    public function testAShareImageTakesOnlyTheFormatsEveryNetworkReads(): void
    {
        $media = $this->createMedia(null, null, 'La boutique')->setMimeType('image/webp');

        $factory = Forms::createFormFactoryBuilder()->addExtension(new ValidatorExtension(Validation::createValidator()))->getFormFactory();

        $plain = $factory->create(MediaTranslationType::class, [], ['media' => $media])->get('file');
        $shared = $factory->create(MediaTranslationType::class, [], ['media' => $media, 'og_image' => true])->get('file');

        $this->assertSame(MediaTranslator::FILE_MIME_TYPES, $plain->getConfig()->getOption('constraints')[0]->mimeTypes);
        $this->assertNotContains('image/avif', MediaTranslator::FILE_MIME_TYPES);
        $this->assertInstanceOf(AllowedUploadExtension::class, $plain->getConfig()->getOption('constraints')[1]);
        $constraint = $shared->getConfig()->getOption('constraints')[0];
        $this->assertSame(MediaTranslationType::OG_IMAGE_MIME_TYPES, $constraint->mimeTypes);
        $this->assertSame(2000000, $constraint->maxSize);
        $this->assertSame('image/jpeg,image/png,image/webp', $shared->getConfig()->getOption('attr')['accept']);
    }

    // A video takes a file of its own type alone, the player announcing the type of the original, and a PDF none at all
    public function testAVideoTakesAFileOfItsOwnType(): void
    {
        $factory = Forms::createFormFactoryBuilder()->addExtension(new ValidatorExtension(Validation::createValidator()))->getFormFactory();
        $media = $this->createMedia(null, null, null)->setMimeType('video/mp4');

        $file = $factory->create(MediaTranslationType::class, [], ['media' => $media, 'translated_file' => 'medias/site/block-video-12-en-1a2b3c4d.mp4']);

        $this->assertSame(['video/mp4'], $file->get('file')->getConfig()->getOption('constraints')[0]->mimeTypes);
        $this->assertSame('video/mp4', $file->get('file')->getConfig()->getOption('attr')['accept']);
        $this->assertSame('text.translated_video', $file->get('file')->getConfig()->getOption('help'));
        $this->assertTrue($file->has('removeFile'));
        $this->assertFalse($factory->create(MediaTranslationType::class, [], ['media' => $media->setMimeType('application/pdf')])->has('file'));
    }

    private function createMedia(?string $label, ?string $description, ?string $alt): Media
    {
        $media = new Media()->setLabel($label)->setDescription($description)->setAlt($alt);
        new \ReflectionProperty(Media::class, 'id')->setValue($media, 12);

        return $media;
    }

    // The type has no media to describe without the option, so its absence must name the option rather than complain about the null a default would have left
    public function testTheTypeRefusesToBeBuiltWithoutTheMediaItDescribes(): void
    {
        $this->expectException(MissingOptionsException::class);

        Forms::createFormFactory()->create(MediaTranslationType::class);
    }

    /** @param array<string, string|null> $values */
    private function createForm(Media $media, array $values): \Symfony\Component\Form\FormInterface
    {
        return Forms::createFormFactory()->create(MediaTranslationType::class, $values, ['media' => $media]);
    }
}
