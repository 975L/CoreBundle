<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Entity\Trait;

use c975L\ConfigBundle\Contract\UserInterface;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class RowTraitsTest extends TestCase
{
    public function testTheUserIsWrittenAndTakenBack(): void
    {
        $user = $this->createStub(UserInterface::class);
        $row = new RowTraitsStub();

        $this->assertNull($row->getUser());
        $this->assertSame($user, $row->setUser($user)->getUser());
        $this->assertNull($row->setUser(null)->getUser());
    }

    // An account that touched a row is deleted without it: the row stays, naming nobody
    public function testDeletingTheAccountLeavesTheRow(): void
    {
        $column = new \ReflectionProperty(RowTraitsStub::class, 'user')->getAttributes(ORM\JoinColumn::class)[0]->newInstance();

        $this->assertSame('SET NULL', $column->onDelete);
    }

    // A listener hands whichever date it holds, the column keeping an immutable one
    #[DataProvider('dates')]
    public function testADateIsKeptImmutable(string $name): void
    {
        $row = new RowTraitsStub();
        $this->assertNull($row->{'get' . $name}());

        $row->{'set' . $name}(new \DateTime('2026-01-02 03:04:05'));

        $this->assertEquals(new \DateTimeImmutable('2026-01-02 03:04:05'), $row->{'get' . $name}());
        $column = new \ReflectionProperty(RowTraitsStub::class, strtolower($name))->getAttributes(ORM\Column::class)[0]->newInstance();
        $this->assertSame(Types::DATETIME_IMMUTABLE, $column->type);
        $this->assertFalse($column->nullable);
    }

    /** @return list<array{string}> */
    public static function dates(): array
    {
        return [['Creation'], ['Modification']];
    }
}
