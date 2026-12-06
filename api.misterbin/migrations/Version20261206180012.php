<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Generated with doctrine:migrations:diff after the upgrade to Doctrine DBAL 4 / ORM 3.
 */
final class Version20261206180012 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Doctrine DBAL 4: store user.roles in a native JSON column (no more DC2Type comment)';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE user CHANGE roles roles JSON NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE user CHANGE roles roles LONGTEXT NOT NULL COMMENT \'(DC2Type:json)\'');
    }
}
