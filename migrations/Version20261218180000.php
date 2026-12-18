<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261218180000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add preventive maintenance scheduling and completion fields.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE maintenances ADD scheduled_date DATETIME DEFAULT NULL, ADD completed_at DATETIME DEFAULT NULL, ADD technician VARCHAR(100) DEFAULT NULL, ADD next_maintenance_date DATETIME DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE maintenances DROP scheduled_date, DROP completed_at, DROP technician, DROP next_maintenance_date');
    }
}
