<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Duplicate of Version20211118081659 (both create the "user" table).
 *
 * It now uses IF NOT EXISTS so that a fresh database can be migrated, and its down() does
 * nothing: the table belongs to Version20211118081659.
 */
final class Version20211209103356 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the user table if it does not exist yet (duplicate of Version20211118081659)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE IF NOT EXISTS user (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, roles LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\', password VARCHAR(255) NOT NULL, is_verified TINYINT(1) NOT NULL, UNIQUE INDEX UNIQ_8D93D649E7927C74 (email), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
    }

    public function down(Schema $schema): void
    {
        // Nothing to do: Version20211118081659 owns the "user" table.
    }
}
