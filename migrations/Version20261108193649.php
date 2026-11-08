<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261108193649 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add the logo and the web site to OAuth clients';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE oauth2_client ADD logo_url VARCHAR(2048) DEFAULT NULL');
        $this->addSql('ALTER TABLE oauth2_client ADD homepage_url VARCHAR(2048) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE oauth2_client DROP logo_url');
        $this->addSql('ALTER TABLE oauth2_client DROP homepage_url');
    }
}
