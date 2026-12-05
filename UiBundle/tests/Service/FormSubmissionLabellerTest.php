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
use c975L\UiBundle\Service\FormSubmissionLabeller;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\Translation\TranslatorInterface;

class FormSubmissionLabellerTest extends TestCase
{
    private function labeller(): FormSubmissionLabeller
    {
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnArgument(0);
        $translator->method('getLocale')->willReturn('en');

        return new FormSubmissionLabeller($translator);
    }

    private function form(): Form
    {
        $form = new Form()->setName('catalog');
        $form->addField(new FormField()->setName('message')->setType(FormField::TYPE_TEXTAREA)->setLabel('Message'));
        $form->addField(new FormField()->setName('agree')->setType(FormField::TYPE_CHECKBOX)->setLabel('Agree'));

        return $form;
    }

    // Each field under its label, a checkbox read as yes or no
    public function testFieldsAreReadUnderTheirLabels(): void
    {
        $this->assertSame(['Message' => 'Hello', 'Agree' => 'label.yes'], $this->labeller()->labelledFields($this->form(), ['message' => 'Hello', 'agree' => true]));
    }

    // A field the caller reads on its own is left out
    public function testExceptedFieldsAreLeftOut(): void
    {
        $this->assertSame(['Agree' => 'label.no'], $this->labeller()->labelledFields($this->form(), ['message' => 'Hello', 'agree' => false], ['message']));
    }
}
