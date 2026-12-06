<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Creates the "bin" and "city" tables.
 *
 * The original 2021 history never had a migration for these two tables (they were created
 * with doctrine:schema:update), so a fresh database could not be migrated. This migration is
 * dated before the others so that it runs first. It uses IF NOT EXISTS, so it is a no-op on
 * databases that already have the tables.
 */
final class Version20211118000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the bin and city tables (missing from the original migration history)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE IF NOT EXISTS bin (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, adress LONGTEXT NOT NULL, lat DOUBLE PRECISION NOT NULL, lon DOUBLE PRECISION NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE IF NOT EXISTS city (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE city');
        $this->addSql('DROP TABLE bin');
    }
}
