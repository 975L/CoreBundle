<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Service;

use c975L\UiBundle\Entity\Form;
use c975L\UiBundle\Entity\FormField;
use c975L\UiBundle\Repository\EmailTemplateRepository;
use c975L\UiBundle\Repository\FormRepository;
use c975L\UiBundle\Service\EmailTemplateFactory;
use c975L\UiBundle\Service\FormSeeder;
use c975L\UiBundle\Service\FormTranslator;
use c975L\UiBundle\Service\ReportFormSeeder;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

class ReportFormSeederTest extends TestCase
{
    // The persisted entities, once the seeder ran over a site holding the given report form
    private function seed(?Form $existing, string $locale = 'fr'): array
    {
        $persisted = new \ArrayObject();
        $entityManager = $this->createStub(EntityManagerInterface::class);
        $entityManager->method('persist')->willReturnCallback(static function (object $entity) use ($persisted): void {
            $persisted[] = $entity;
        });
        $formRepository = $this->createStub(FormRepository::class);
        $formRepository->method('findOneBy')->willReturn($existing);

        new ReportFormSeeder(new FormSeeder($entityManager, $formRepository, $this->createStub(EmailTemplateRepository::class), new EmailTemplateFactory(), new FormTranslator(), $locale))->ensure();

        return $persisted->getArrayCopy();
    }

    // A restricted form with no action, its message required and its address optional
    public function testTheReportFormIsSeeded(): void
    {
        $persisted = $this->seed(null);

        $this->assertCount(1, $persisted);
        $form = $persisted[0];
        $this->assertInstanceOf(Form::class, $form);
        $this->assertSame(ReportFormSeeder::FORM_NAME, $form->getName());
        $this->assertNull($form->getAction());
        $this->assertTrue($form->isRestricted());
        $fields = [];
        foreach ($form->getFields() as $field) {
            $fields[$field->getName()] = [$field->getType(), $field->isRequired()];
        }
        $this->assertSame([ReportFormSeeder::MESSAGE_FIELD => [FormField::TYPE_TEXTAREA, true], ReportFormSeeder::EMAIL_FIELD => [FormField::TYPE_EMAIL, false]], $fields);
    }

    // A form already in place is left as its administrator made it
    public function testAnExistingFormIsLeftAlone(): void
    {
        $this->assertSame([], $this->seed(new Form()->setName(ReportFormSeeder::FORM_NAME)));
    }

    // Every language shipped has its own field labels, an unknown one reading the English ones
    public function testTheLabelsAreWrittenInEveryLanguageShipped(): void
    {
        $labels = [];
        foreach (['en', 'fr', 'es', 'it', 'de', 'pt', 'nl', 'sv', 'no', 'fi', 'ja', 'da', 'pl', 'el', 'cs', 'hu', 'ro', 'sk', 'bg', 'hr', 'sl', 'et', 'lv', 'lt', 'is'] as $locale) {
            $form = $this->seed(null, $locale)[0];
            $labels[$locale] = implode('|', $form->getFields()->map(static fn (FormField $field): string => (string) $field->getLabel())->toArray());
        }

        $this->assertSame($labels['en'], $labels['ja']);
        unset($labels['ja']);
        $this->assertSame($labels, array_unique($labels));
    }
}
