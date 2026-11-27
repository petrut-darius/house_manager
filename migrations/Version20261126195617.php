<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261126195617 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE invitation ADD status VARCHAR(10) NOT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_F11D61A25F37A13B ON invitation (token)');
        $this->addSql('ALTER INDEX idx_f11d61a29d86650f RENAME TO IDX_F11D61A2A76ED395');
        $this->addSql('ALTER INDEX idx_f11d61a243330d24 RENAME TO IDX_F11D61A2C35E566A');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP INDEX UNIQ_F11D61A25F37A13B');
        $this->addSql('ALTER TABLE invitation DROP status');
        $this->addSql('ALTER INDEX idx_f11d61a2a76ed395 RENAME TO idx_f11d61a29d86650f');
        $this->addSql('ALTER INDEX idx_f11d61a2c35e566a RENAME TO idx_f11d61a243330d24');
    }
}
