<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Mcp;

use c975L\ConfigBundle\Mcp\McpGuard;
use c975L\ConfigBundle\Tests\Mcp\McpGuardTestTrait;
use c975L\UiBundle\Entity\Form;
use c975L\UiBundle\Entity\FormField;
use c975L\UiBundle\Mcp\FormTools;
use c975L\UiBundle\Repository\FormFieldRepository;
use c975L\UiBundle\Repository\FormRepository;
use c975L\UiBundle\Service\FormFieldNamer;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\String\Slugger\AsciiSlugger;

class FormToolsTest extends TestCase
{
    use McpGuardTestTrait;

    // The list and the read read, the field edit writes
    public function testTools(): void
    {
        $tools = iterator_to_array($this->tools()->getMcpTools(), false);

        $this->assertSame(['ui_form_list', 'ui_form_get', 'ui_form_field_edit'], array_map(static fn ($tool): string => $tool->name, $tools));
        $this->assertSame([false, false, true], array_map(static fn ($tool): bool => $tool->writes, $tools));
    }

    // The forms by name, each with whether it is open and seeded
    public function testList(): void
    {
        $repository = $this->createStub(FormRepository::class);
        $repository->method('findBy')->willReturn([$this->form(1)->setEnabled(false)->setRestricted(true)]);

        $this->assertSame([['id' => 1, 'name' => 'catalog', 'enabled' => false, 'seeded' => true]], $this->tools($repository)->list());
    }

    // A form with its fields in order
    public function testGet(): void
    {
        $form = $this->form(1);
        $repository = $this->createStub(FormRepository::class);
        $repository->method('find')->willReturn($form);

        $read = $this->tools($repository)->get(1);

        $this->assertSame(['item-1'], array_column($read['fields'], 'label'));
        $this->assertSame(['item-1'], array_column($read['fields'], 'name'));
    }

    // A new label renames the field as the back office does, an empty placeholder clears it, flushed once
    public function testEdit(): void
    {
        $form = $this->form(1);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->once())->method('flush');

        $field = $this->tools(fields: $this->holding($form->getFields()->first()), entityManager: $entityManager)->edit(1, ' Item 2 ', ' ');

        $this->assertSame(['Item 2', 'item-2', null], [$field['label'], $field['name'], $field['placeholder']]);
    }

    // The label left out is kept, only the placeholder written
    public function testEditPlaceholderOnly(): void
    {
        $form = $this->form(1);

        $field = $this->tools(fields: $this->holding($form->getFields()->first()))->edit(1, placeholder: 'placeholder-1');

        $this->assertSame(['item-1', 'placeholder-1'], [$field['label'], $field['placeholder']]);
    }

    // What the form's constraints refuse is not flushed
    public function testEditRefusedByTheConstraints(): void
    {
        $form = $this->form(1);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->never())->method('flush');

        $this->assertSame('item: blank', $this->refusal(fn () => $this->tools(fields: $this->holding($form->getFields()->first()), entityManager: $entityManager, guard: $this->guard(violation: 'blank'))->edit(1, '')));
    }

    // An unknown id is refused, an account without the admin role before anything is looked up
    public function testRefusals(): void
    {
        $repository = $this->createMock(FormRepository::class);
        $repository->expects($this->never())->method('findBy');
        $fields = $this->createMock(FormFieldRepository::class);
        $fields->expects($this->never())->method('find');

        $this->assertSame('No form 9.', $this->refusal(fn () => $this->tools()->get(9)));
        $this->assertSame('No form field 9.', $this->refusal(fn () => $this->tools()->edit(9, 'item-2')));
        $this->assertSame('This account may not work on the forms.', $this->refusal(fn () => $this->tools($repository, guard: $this->guard(['site-role-editor']))->list()));
        $this->assertSame('This account may not work on the forms.', $this->refusal(fn () => $this->tools(fields: $fields, guard: $this->guard(['site-role-editor']))->edit(1, 'item-2')));
    }

    // A field repository finding the field given by its id
    private function holding(FormField $field): FormFieldRepository
    {
        $repository = $this->createStub(FormFieldRepository::class);
        $repository->method('find')->willReturn($field);

        return $repository;
    }

    // A form holding one text field, ids set as Doctrine would
    private function form(int $id): Form
    {
        $field = new FormField()->setLabel('item-1')->setName('item-1')->setType('text');
        new \ReflectionProperty(FormField::class, 'id')->setValue($field, $id);
        $form = new Form()->setName('catalog')->addField($field);
        new \ReflectionProperty(Form::class, 'id')->setValue($form, $id);

        return $form;
    }

    // The tools over the services given, an admin account by default
    private function tools(?FormRepository $repository = null, ?FormFieldRepository $fields = null, ?EntityManagerInterface $entityManager = null, ?McpGuard $guard = null): FormTools
    {
        return new FormTools(
            $repository ?? $this->createStub(FormRepository::class),
            $fields ?? $this->createStub(FormFieldRepository::class),
            new FormFieldNamer(new AsciiSlugger()),
            $entityManager ?? $this->createStub(EntityManagerInterface::class),
            $guard ?? $this->guard(),
        );
    }
}
