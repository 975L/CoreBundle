<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Mcp;

use c975L\ConfigBundle\Mcp\McpGuard;
use c975L\ConfigBundle\Mcp\McpTool;
use c975L\UiBundle\Entity\Form;
use c975L\UiBundle\Entity\FormField;
use c975L\UiBundle\Repository\FormFieldRepository;
use c975L\UiBundle\Repository\FormRepository;
use c975L\UiBundle\Service\FormFieldNamer;
use Doctrine\ORM\EntityManagerInterface;
use Mcp\Server\Exception\ToolCallException;

// The forms on the site's MCP endpoint, for an account that edits them on the back office (see FormCrudController): listed, read field by field, the label and placeholder of a field written with the names the back office derives - what a form does when sent, where it sends it, what visitors sent and the fields themselves left to a human
class FormTools
{
    public function __construct(
        private readonly FormRepository $formRepository,
        private readonly FormFieldRepository $formFieldRepository,
        private readonly FormFieldNamer $formFieldNamer,
        private readonly EntityManagerInterface $entityManager,
        private readonly McpGuard $guard,
    ) {
    }

    /** @return iterable<McpTool> */
    public function getMcpTools(): iterable
    {
        yield new McpTool('ui_form_list', 'Forms', 'The forms of the site (contact, sign-up, calculators...), by name, each with whether it is open and whether its bundle seeded it.', $this->list(...));
        yield new McpTool('ui_form_get', 'Form', 'A form field by field, in order: label, name, type, placeholder, whether it is required.', $this->get(...));
        yield new McpTool('ui_form_field_edit', 'Write a form field', 'Changes only the label or placeholder given of a form field, shown at once; a new label renames the field as the back office does, refused when a calculator formula reads its former name.', $this->edit(...), true);
    }

    // The forms by name
    /** @return list<array{id: ?int, name: ?string, enabled: bool, seeded: bool}> */
    public function list(): array
    {
        $this->admin();

        return array_map(
            static fn (Form $form): array => ['id' => $form->getId(), 'name' => $form->getName(), 'enabled' => $form->isEnabled(), 'seeded' => $form->isRestricted()],
            $this->formRepository->findBy([], ['name' => 'ASC']),
        );
    }

    // A form with its fields in order, never its action's settings nor what visitors sent
    /**
     * @param int $form id of the form
     *
     * @return array{id: ?int, name: ?string, enabled: bool, seeded: bool, fields: list<array<string, mixed>>}
     */
    public function get(int $form): array
    {
        $this->admin();
        $found = $this->formRepository->find($form);
        if (!$found instanceof Form) {
            throw new ToolCallException(sprintf('No form %d.', $form));
        }

        return [
            'id' => $found->getId(),
            'name' => $found->getName(),
            'enabled' => $found->isEnabled(),
            'seeded' => $found->isRestricted(),
            'fields' => array_values(array_map($this->field(...), $found->getFields()->toArray())),
        ];
    }

    // A field's label or placeholder changed, only those given, the names derived again and the whole form checked as its screen checks it
    /**
     * @param int     $field       id of the field, as the form gives it
     * @param ?string $label       its new label, never empty
     * @param ?string $placeholder its new placeholder, empty to clear it
     *
     * @return array<string, mixed>
     */
    public function edit(int $field, ?string $label = null, ?string $placeholder = null): array
    {
        $this->admin();
        $found = $this->formFieldRepository->find($field);
        $form = $found?->getForm();
        if (!$found instanceof FormField || !$form instanceof Form) {
            throw new ToolCallException(sprintf('No form field %d.', $field));
        }
        if (null !== $label) {
            $found->setLabel(trim($label));
        }
        if (null !== $placeholder) {
            $found->setPlaceholder('' === trim($placeholder) ? null : trim($placeholder));
        }
        $this->formFieldNamer->nameFields($form);
        $this->guard->valid($form);
        $this->entityManager->flush();

        return $this->field($found);
    }

    // The forms are the administrator's business, as on the back office
    private function admin(): void
    {
        $this->guard->role('site-role-admin', 'This account may not work on the forms.');
    }

    // A field as the tools give it
    /** @return array<string, mixed> */
    private function field(FormField $field): array
    {
        return [
            'id' => $field->getId(),
            'label' => $field->getLabel(),
            'name' => $field->getName(),
            'type' => $field->getType(),
            'placeholder' => $field->getPlaceholder(),
            'required' => $field->isRequired(),
        ];
    }
}
