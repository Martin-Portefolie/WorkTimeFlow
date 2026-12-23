<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261223140000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Keep the single company at ID 1 and preserve its rates.';
    }

    public function up(Schema $schema): void
    {
        $companyIds = $this->connection->fetchFirstColumn('SELECT id FROM company ORDER BY id');
        if (count($companyIds) > 1) {
            throw new \RuntimeException('More than one company exists; review their data before choosing the singleton.');
        }

        if ($companyIds === []) {
            $this->addSql("INSERT INTO company (id, name, logo, currency) VALUES (1, NULL, NULL, 'DKK')");
        } elseif ((int) $companyIds[0] !== 1) {
            $previousCompanyId = (int) $companyIds[0];
            // Copy first, then move the existing rate references before deleting the old row.
            $this->addSql('INSERT INTO company (id, name, logo, currency) SELECT 1, name, logo, currency FROM company WHERE id = ?', [$previousCompanyId]);
            $this->addSql('UPDATE rate SET company_id = 1 WHERE company_id = ?', [$previousCompanyId]);
            $this->addSql('DELETE FROM company WHERE id = ?', [$previousCompanyId]);
        }

        $this->addSql('ALTER TABLE rate DROP FOREIGN KEY FK_DFEC3F39979B1AD6');
        $this->addSql('ALTER TABLE company MODIFY id INT NOT NULL');
        $this->addSql('ALTER TABLE rate ADD CONSTRAINT FK_DFEC3F39979B1AD6 FOREIGN KEY (company_id) REFERENCES company (id)');
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('The previous generated company ID cannot be reconstructed.');
    }
}
