<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261223160000 extends AbstractMigration
{
    public function isTransactional(): bool
    {
        return false;
    }

    public function getDescription(): string
    {
        return 'Allow a Todo to have one assignee. Existing Todos remain unassigned.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE todo ADD assignee_id INT DEFAULT NULL, ADD INDEX IDX_TODO_ASSIGNEE (assignee_id), ADD CONSTRAINT FK_TODO_ASSIGNEE FOREIGN KEY (assignee_id) REFERENCES user (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE todo DROP FOREIGN KEY FK_TODO_ASSIGNEE, DROP COLUMN assignee_id');
    }
}
