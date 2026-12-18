<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261217180000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add reservation lifecycle timestamps and backfill existing booking dates.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(
            'ALTER TABLE reservations ' .
            'ADD created_at DATETIME DEFAULT NULL COMMENT "(DC2Type:datetime_immutable)", ' .
            'ADD confirmed_at DATETIME DEFAULT NULL COMMENT "(DC2Type:datetime_immutable)", ' .
            'ADD cancelled_at DATETIME DEFAULT NULL COMMENT "(DC2Type:datetime_immutable)"'
        );
        $this->addSql(
            "UPDATE reservations SET status = 'accepté' WHERE status = 'confirmé'"
        );
        $this->addSql(
            "UPDATE reservations SET created_at = CURRENT_TIMESTAMP, " .
            "confirmed_at = CASE WHEN status = 'accepté' THEN CURRENT_TIMESTAMP ELSE NULL END, " .
            "cancelled_at = CASE WHEN status = 'annulé' THEN CURRENT_TIMESTAMP ELSE NULL END"
        );
        $this->addSql(
            'ALTER TABLE reservations MODIFY created_at DATETIME NOT NULL COMMENT "(DC2Type:datetime_immutable)"'
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE reservations DROP created_at, DROP confirmed_at, DROP cancelled_at');
    }
}
