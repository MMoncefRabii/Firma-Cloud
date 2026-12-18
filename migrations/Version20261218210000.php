<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261218210000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Remove the standalone maintenance records after consolidating maintenance into tasks.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('DROP TABLE maintenances');
    }

    public function down(Schema $schema): void
    {
        $this->addSql("CREATE TABLE maintenances (id INT AUTO_INCREMENT NOT NULL, infrastructure_id INT NOT NULL, nom_maintenance VARCHAR(50) NOT NULL, type_maintenance VARCHAR(50) NOT NULL, date_maintenance DATETIME NOT NULL, description_maintenance VARCHAR(255) NOT NULL, etat_maintenance VARCHAR(50) NOT NULL, cout_maintenance DOUBLE PRECISION NOT NULL, scheduled_date DATETIME DEFAULT NULL, completed_at DATETIME DEFAULT NULL, technician VARCHAR(100) DEFAULT NULL, next_maintenance_date DATETIME DEFAULT NULL, INDEX IDX_C2F7112F243E7A84 (infrastructure_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB");
        $this->addSql('ALTER TABLE maintenances ADD CONSTRAINT FK_C2F7112F243E7A84 FOREIGN KEY (infrastructure_id) REFERENCES infrastructures (id) ON DELETE CASCADE');
    }
}
