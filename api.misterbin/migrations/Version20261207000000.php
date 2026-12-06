<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * - Drops the unused "city" table (the City entity was removed).
 * - bin.imported: only imported bins are updated/removed by the open-data sync. Rows whose name
 *   is a 40-character hex id come from the former import (Opendatasoft recordid) and are marked
 *   as imported, so the next sync replaces them with the id_cav-based records.
 * - user.reset_token_hash / reset_token_expires_at: admin password reset.
 */
final class Version20261207000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Drop city, add bin.imported and the password reset columns';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('DROP TABLE IF EXISTS city');
        $this->addSql('ALTER TABLE bin ADD imported TINYINT(1) DEFAULT 0 NOT NULL');
        $this->addSql("UPDATE bin SET imported = 1 WHERE name REGEXP '^[0-9a-f]{40}$'");
        $this->addSql('CREATE INDEX idx_bin_imported_name ON bin (imported, name)');
        $this->addSql('ALTER TABLE user ADD reset_token_hash VARCHAR(64) DEFAULT NULL, ADD reset_token_expires_at DATETIME DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE user DROP reset_token_hash, DROP reset_token_expires_at');
        $this->addSql('DROP INDEX idx_bin_imported_name ON bin');
        $this->addSql('ALTER TABLE bin DROP imported');
        $this->addSql('CREATE TABLE city (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
    }
}
