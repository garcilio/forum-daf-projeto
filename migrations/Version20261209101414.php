<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261209101414 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the question_tags table.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE question_tags (question_id UUID NOT NULL, tag_id INT NOT NULL, PRIMARY KEY (question_id, tag_id))');
        $this->addSql('CREATE INDEX IDX_315279C91E27F6BF ON question_tags (question_id)');
        $this->addSql('CREATE INDEX IDX_315279C9BAD26311 ON question_tags (tag_id)');
        $this->addSql('ALTER TABLE question_tags ADD CONSTRAINT FK_315279C91E27F6BF FOREIGN KEY (question_id) REFERENCES questions (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE question_tags ADD CONSTRAINT FK_315279C9BAD26311 FOREIGN KEY (tag_id) REFERENCES tags (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE question_tags DROP CONSTRAINT FK_315279C91E27F6BF');
        $this->addSql('ALTER TABLE question_tags DROP CONSTRAINT FK_315279C9BAD26311');
        $this->addSql('DROP TABLE question_tags');
    }
}
