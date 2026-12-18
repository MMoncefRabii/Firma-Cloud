<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261217160000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add inventory management fields and timestamps to resources.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(
            'ALTER TABLE ressources ' .
            'ADD inventory_managed TINYINT(1) DEFAULT 0 NOT NULL, ' .
            'ADD quantity DOUBLE PRECISION DEFAULT NULL, ' .
            'ADD unit VARCHAR(20) DEFAULT NULL, ' .
            'ADD cost DOUBLE PRECISION DEFAULT NULL, ' .
            'ADD acquisition_date DATE DEFAULT NULL COMMENT "(DC2Type:date_immutable)", ' .
            'ADD status VARCHAR(20) DEFAULT NULL, ' .
            'ADD created_at DATETIME DEFAULT NULL COMMENT "(DC2Type:datetime_immutable)", ' .
            'ADD updated_at DATETIME DEFAULT NULL COMMENT "(DC2Type:datetime_immutable)"'
        );
        $this->addSql(
            'UPDATE ressources SET status = "Disponible", created_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP'
        );
        $this->addSql(
            'ALTER TABLE ressources ' .
            'MODIFY status VARCHAR(20) NOT NULL, ' .
            'MODIFY created_at DATETIME NOT NULL COMMENT "(DC2Type:datetime_immutable)", ' .
            'MODIFY updated_at DATETIME NOT NULL COMMENT "(DC2Type:datetime_immutable)"'
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql(
            'ALTER TABLE ressources DROP inventory_managed, DROP quantity, DROP unit, DROP cost, ' .
            'DROP acquisition_date, DROP status, DROP created_at, DROP updated_at'
        );
    }
}
