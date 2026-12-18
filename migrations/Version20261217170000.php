<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261217170000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add unit, cost, status, and timestamps to productions.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(
            'ALTER TABLE productions ' .
            'ADD unit_production VARCHAR(20) DEFAULT NULL, ' .
            'ADD cost DOUBLE PRECISION DEFAULT NULL, ' .
            'ADD status VARCHAR(20) DEFAULT NULL, ' .
            'ADD created_at DATETIME DEFAULT NULL COMMENT "(DC2Type:datetime_immutable)", ' .
            'ADD updated_at DATETIME DEFAULT NULL COMMENT "(DC2Type:datetime_immutable)"'
        );
        $this->addSql(
            'UPDATE productions SET unit_production = "kg", status = "Terminée", created_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP'
        );
        $this->addSql(
            'ALTER TABLE productions ' .
            'MODIFY unit_production VARCHAR(20) NOT NULL, ' .
            'MODIFY status VARCHAR(20) NOT NULL, ' .
            'MODIFY created_at DATETIME NOT NULL COMMENT "(DC2Type:datetime_immutable)", ' .
            'MODIFY updated_at DATETIME NOT NULL COMMENT "(DC2Type:datetime_immutable)"'
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql(
            'ALTER TABLE productions DROP unit_production, DROP cost, DROP status, DROP created_at, DROP updated_at'
        );
    }
}
