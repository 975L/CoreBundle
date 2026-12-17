<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;

// FormField::$price moves from euros held in a float to cents held in an int: a generated diff would only change the type and turn 400 € into 4 €. Registered by c975LUiBundle::prependExtension(), played by each site's doctrine:migrations:migrate before its diff. Writes nothing where there is nothing to convert (no table yet, or already in cents), and the swap is one statement, so a run cut short is replayed from the untouched euros
final class Version20261217100000 extends AbstractMigration
{
    public const string TABLE = 'site_form_field';

    // Read by the migrations' status command
    public function getDescription(): string
    {
        return 'Form field prices held in cents';
    }

    // Copies the euros into a cents column, then drops the euros and renames the cents in one statement
    public function up(Schema $schema): void
    {
        if (!self::needsConversion($schema)) {
            return;
        }

        if (!$schema->getTable(self::TABLE)->hasColumn('price_cents')) {
            $this->addSql('ALTER TABLE site_form_field ADD price_cents INT DEFAULT NULL');
        }
        $this->addSql('UPDATE site_form_field SET price_cents = ROUND(price * 100)');
        $this->addSql('ALTER TABLE site_form_field DROP price, CHANGE price_cents price INT DEFAULT NULL');
    }

    // Back to euros, the same way round
    public function down(Schema $schema): void
    {
        if (!$schema->hasTable(self::TABLE) || !$schema->getTable(self::TABLE)->hasColumn('price')) {
            return;
        }

        $this->addSql('ALTER TABLE site_form_field ADD price_euros DOUBLE PRECISION DEFAULT NULL');
        $this->addSql('UPDATE site_form_field SET price_euros = price / 100');
        $this->addSql('ALTER TABLE site_form_field DROP price, CHANGE price_euros price DOUBLE PRECISION DEFAULT NULL');
    }

    // DDL commits on its own in MySQL and MariaDB, a transaction would only hide that
    public function isTransactional(): bool
    {
        return false;
    }

    // True while the table holds its prices in anything but an int
    public static function needsConversion(Schema $schema): bool
    {
        if (!$schema->hasTable(self::TABLE) || !$schema->getTable(self::TABLE)->hasColumn('price')) {
            return false;
        }

        return Types::INTEGER !== $schema->getTable(self::TABLE)->getColumn('price')->getTypeName();
    }
}
