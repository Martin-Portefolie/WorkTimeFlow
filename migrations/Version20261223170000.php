<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261223170000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Allow unscheduled Todos on the Kanban board and retain existing dates.';
    }

    public function isTransactional(): bool
    {
        return false;
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE todo MODIFY date_start DATETIME DEFAULT NULL, MODIFY date_end DATETIME DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->abortIf((bool) $this->connection->fetchOne('SELECT 1 FROM todo WHERE date_start IS NULL OR date_end IS NULL LIMIT 1'), 'Assign dates to unscheduled Todos before reverting.');
        $this->addSql('ALTER TABLE todo MODIFY date_start DATETIME NOT NULL, MODIFY date_end DATETIME NOT NULL');
    }
}
