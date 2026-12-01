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
use c975L\UiBundle\Entity\FormField;
use c975L\UiBundle\Entity\FormFieldTemplate;
use Doctrine\ORM\EntityManagerInterface;
use Mcp\Server\Exception\ToolCallException;

// The field templates the forms are built from, an administrator's as on their screen, a template the site seeded never deleted
class FieldTemplateTools
{
    public function __construct(
        private readonly McpGuard $guard,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    /** @return iterable<McpTool> */
    public function getMcpTools(): iterable
    {
        yield new McpTool('ui_field_templates', 'Form field templates', 'For an administrator: the field templates the forms are built from: name, label, placeholder, type, required, seeded.', $this->templates(...));
        yield new McpTool('ui_field_template_save', 'Save a field template', 'For an administrator: adds a field template or changes only what is given of one: name, label, placeholder, type, required.', $this->save(...), true);
        yield new McpTool('ui_field_template_delete', 'Delete a field template', 'For an administrator: deletes a field template the site did not seed.', $this->delete(...), true, true);
    }

    // The field templates
    /** @return list<array<string, mixed>> */
    public function templates(): array
    {
        $this->admin();

        return array_map(self::template(...), $this->entityManager->getRepository(FormFieldTemplate::class)->findBy([], ['name' => 'ASC']));
    }

    // A field template added or the one named changed in what is given only
    /**
     * @param ?int    $template    id of the template changed, none to add one
     * @param ?string $name        its name in the templates' list
     * @param ?string $label       the label of the field it makes
     * @param ?string $placeholder its placeholder, empty to clear it
     * @param ?string $type        its type, one of those the forms take
     * @param ?bool   $required    whether the field is required
     *
     * @return array<string, mixed>
     */
    public function save(?int $template = null, ?string $name = null, ?string $label = null, ?string $placeholder = null, ?string $type = null, ?bool $required = null): array
    {
        $this->admin();
        $row = null === $template ? new FormFieldTemplate() : $this->found($template);
        if (null === $row->getId() && (null === $name || null === $label)) {
            throw new ToolCallException('A new template takes its name and its label.');
        }
        $row->setName(trim($name ?? (string) $row->getName()))->setFieldLabel(trim($label ?? (string) $row->getFieldLabel()))->setRequired($required ?? $row->isRequired());
        self::fill($row, $placeholder, $type);
        $this->guard->valid($row);
        if (null === $row->getId()) {
            $this->entityManager->persist($row);
        }
        $this->entityManager->flush();

        return self::template($row);
    }

    // A field template deleted, a seeded one kept
    /**
     * @param int $template id of the template
     *
     * @return array{id: int}
     */
    public function delete(int $template): array
    {
        $this->admin();
        $row = $this->found($template);
        if ($row->isRestricted()) {
            throw new ToolCallException('The site seeded this template: it stays.');
        }
        $this->entityManager->remove($row);
        $this->entityManager->flush();

        return ['id' => $template];
    }

    // The templates are the administrator's, as on their screen
    private function admin(): void
    {
        $this->guard->role('site-role-admin', 'Only an administrator works on the field templates.');
    }

    // A template by its id
    private function found(int $id): FormFieldTemplate
    {
        return $this->entityManager->find(FormFieldTemplate::class, $id) ?? throw new ToolCallException(sprintf('No field template %d.', $id));
    }

    // The placeholder and the type given set on the template
    private static function fill(FormFieldTemplate $row, ?string $placeholder, ?string $type): void
    {
        if (null !== $placeholder) {
            $row->setPlaceholder('' === trim($placeholder) ? null : trim($placeholder));
        }
        if (null !== $type) {
            $row->setType(\in_array($type, FormField::TYPES, true) ? $type : throw new ToolCallException(sprintf('The type is one of %s.', implode(', ', FormField::TYPES))));
        }
    }

    // A template as the tools give it
    /** @return array<string, mixed> */
    private static function template(FormFieldTemplate $template): array
    {
        return ['id' => $template->getId(), 'name' => $template->getName(), 'label' => $template->getFieldLabel(), 'placeholder' => $template->getPlaceholder(), 'type' => $template->getType(), 'required' => $template->isRequired(), 'seeded' => $template->isRestricted()];
    }
}
