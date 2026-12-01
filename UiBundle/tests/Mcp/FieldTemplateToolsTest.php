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
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\UiBundle\Entity\AiSearchAnswer;
use c975L\UiBundle\Entity\FormField;
use c975L\UiBundle\Entity\FormFieldTemplate;
use c975L\UiBundle\Mcp\AiAnswerTools;
use c975L\UiBundle\Mcp\FieldTemplateTools;
use Doctrine\ORM\EntityManagerInterface;
use Mcp\Server\Exception\ToolCallException;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Validator\ConstraintViolationList;
use Symfony\Component\Validator\Validator\ValidatorInterface;

// The field templates an administrator keeps, a seeded one never deleted, and the AI answers an editor reads and an administrator deletes
class FieldTemplateToolsTest extends TestCase
{
    // A template added with its name and label, a type the forms do not take refused, a seeded one kept
    public function testTemplates(): void
    {
        $seeded = new FormFieldTemplate()->setName('item-1')->setFieldLabel('label-1')->setRestricted(true);
        new \ReflectionProperty(FormFieldTemplate::class, 'id')->setValue($seeded, 1);
        $persisted = [];
        $entityManager = $this->createStub(EntityManagerInterface::class);
        $entityManager->method('find')->willReturn($seeded);
        $entityManager->method('persist')->willReturnCallback(static function (object $entity) use (&$persisted): void {
            $persisted[] = $entity;
        });
        $tools = new FieldTemplateTools($this->guard(['site-role-admin']), $entityManager);

        $this->assertSame(FormField::TYPE_EMAIL, $tools->save(null, 'item-2', 'label-2', type: FormField::TYPE_EMAIL)['type']);
        $this->assertInstanceOf(FormFieldTemplate::class, $persisted[0]);
        $this->assertStringContainsString('name and its label', $this->refusal(static fn (): array => $tools->save(null, 'item-3')));
        $this->assertStringContainsString('The type is one of', $this->refusal(static fn (): array => $tools->save(1, type: 'colour')));
        $this->assertStringContainsString('seeded', $this->refusal(static fn (): array => $tools->delete(1)));
        $this->assertStringContainsString('administrator', $this->refusal(fn (): array => new FieldTemplateTools($this->guard(['site-role-editor']), $entityManager)->templates()));
    }

    // An editor reads the answers but deletes none
    public function testAnswers(): void
    {
        $entityManager = $this->createStub(EntityManagerInterface::class);
        $entityManager->method('find')->willReturn($this->createStub(AiSearchAnswer::class));
        $editor = new AiAnswerTools($this->guard(['site-role-editor']), $entityManager);

        $this->assertStringContainsString('administrator', $this->refusal(static fn (): array => $editor->delete(1)));
        $this->assertSame(['id' => 1], new AiAnswerTools($this->guard(['site-role-admin']), $entityManager)->delete(1));
        $this->assertStringContainsString('may not', $this->refusal(fn (): array => new AiAnswerTools($this->guard([]), $entityManager)->answers()));
    }

    // The guard of an account holding the role entries given
    /** @param list<string> $roles */
    private function guard(array $roles): McpGuard
    {
        $config = $this->createStub(ConfigServiceInterface::class);
        $config->method('get')->willReturnCallback(static fn (string $key): string => 'ROLE_' . $key);
        $security = $this->createStub(Security::class);
        $security->method('isGranted')->willReturnCallback(static fn (string $role): bool => \in_array(substr($role, 5), $roles, true));
        $validator = $this->createStub(ValidatorInterface::class);
        $validator->method('validate')->willReturn(new ConstraintViolationList());

        return new McpGuard($security, $config, $validator);
    }

    // The message of the refusal a call ends on, the test failed when it ends on none
    private function refusal(callable $call): string
    {
        try {
            $call();
        } catch (ToolCallException $exception) {
            return $exception->getMessage();
        }

        $this->fail('The call was not refused.');
    }
}
