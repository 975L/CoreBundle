<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Migrations;

use c975L\UiBundle\Migrations\Version20261217100000;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Schema\Column;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Schema\Table;
use Doctrine\DBAL\Types\Types;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

// The form field prices move from euros to cents once, and only where a float still holds them
class Version20261217100000Test extends TestCase
{
    public function testAFloatPriceIsConvertedToCentsThenSwapped(): void
    {
        $this->assertSame([
            'ALTER TABLE site_form_field ADD price_cents INT DEFAULT NULL',
            'UPDATE site_form_field SET price_cents = ROUND(price * 100)',
            'ALTER TABLE site_form_field DROP price, CHANGE price_cents price INT DEFAULT NULL',
        ], $this->sqlUp($this->schema(Types::FLOAT)));
    }

    // A run cut short after the cents column was added starts again from the euros, never from cents already multiplied
    public function testARunCutShortIsReplayedFromTheEuros(): void
    {
        $this->assertSame([
            'UPDATE site_form_field SET price_cents = ROUND(price * 100)',
            'ALTER TABLE site_form_field DROP price, CHANGE price_cents price INT DEFAULT NULL',
        ], $this->sqlUp($this->schema(Types::FLOAT, true)));
    }

    // A site created after the change, or already converted, has nothing to do
    public function testNothingIsWrittenWhereThePricesAreAlreadyInCents(): void
    {
        $this->assertSame([], $this->sqlUp($this->schema(Types::INTEGER)));
        $this->assertSame([], $this->sqlUp(new Schema()));
    }

    // Builds a schema holding the field table with its price in the given type, and the cents column of a run cut short
    private function schema(string $priceType, bool $withCents = false): Schema
    {
        $table = Table::editor()
            ->setUnquotedName('site_form_field')
            ->setColumns($this->column('id', Types::INTEGER, true), $this->column('price', $priceType));
        if ($withCents) {
            $table->addColumn($this->column('price_cents', Types::INTEGER));
        }

        return Schema::editor()->addTable($table->create())->create();
    }

    // Builds one column, nullable unless said otherwise
    private function column(string $name, string $type, bool $notNull = false): Column
    {
        return Column::editor()->setUnquotedName($name)->setTypeName($type)->setNotNull($notNull)->create();
    }

    // The statements the migration queues for the given schema
    /**
     * @return list<string>
     */
    private function sqlUp(Schema $schema): array
    {
        $migration = new Version20261217100000($this->createStub(Connection::class), new NullLogger());
        $migration->up($schema);

        return array_map(static fn ($query): string => $query->getStatement(), $migration->getSql());
    }
}
