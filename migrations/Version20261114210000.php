<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261114210000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Give every rate its own currency; copy its company currency once without changing amounts.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE rate ADD currency VARCHAR(3) DEFAULT NULL');
        $this->addSql('UPDATE rate INNER JOIN company ON rate.company_id = company.id SET rate.currency = company.currency');
        $this->addSql('ALTER TABLE rate MODIFY currency VARCHAR(3) NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Dropping per-rate currencies would lose their meaning when they differ from the company currency.');
    }
}
