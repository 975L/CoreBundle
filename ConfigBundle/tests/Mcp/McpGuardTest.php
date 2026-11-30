<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Mcp;

use c975L\ConfigBundle\Mcp\McpGuard;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validation;

class McpGuardTest extends TestCase
{
    use McpGuardTestTrait;

    // The role the entry names is asked of the account, the refusal given when it lacks it
    public function testRole(): void
    {
        $guard = $this->guard(['site-role-editor']);

        $guard->role('site-role-editor', 'refused');
        $this->assertSame('refused', $this->refusal(static fn () => $guard->role('site-role-admin', 'refused')));
    }

    // Every violation is told with the property it is about, those of the class without one
    public function testValid(): void
    {
        $guard = new McpGuard($this->createStub(Security::class), $this->createStub(ConfigServiceInterface::class), Validation::createValidatorBuilder()->enableAttributeMapping()->getValidator());
        $entity = new #[Assert\Expression('this.item !== "item-2"', message: 'class-level')] class {
            #[Assert\Length(max: 5)]
            public string $item = 'item-1';
        };

        $guard->valid($entity);
        $entity->item = 'item-12';
        $this->assertStringStartsWith('item: ', $this->refusal(static fn () => $guard->valid($entity)));
        $entity->item = 'item-2';
        $this->assertSame('class-level', $this->refusal(static fn () => $guard->valid($entity)));
    }
}
