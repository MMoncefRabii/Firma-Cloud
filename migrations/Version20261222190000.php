<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261222190000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add structured event metadata to notifications.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(
            'ALTER TABLE notification ' .
            'ADD event_type VARCHAR(80) DEFAULT NULL, ' .
            'ADD category VARCHAR(40) DEFAULT NULL, ' .
            'ADD severity VARCHAR(16) DEFAULT NULL'
        );
        $this->addSql(
            "UPDATE notification SET " .
            "event_type = CASE WHEN reservation_id IS NOT NULL THEN 'reservation.legacy' ELSE 'legacy' END, " .
            "category = CASE WHEN reservation_id IS NOT NULL THEN 'reservation' ELSE 'general' END, " .
            "severity = 'medium'"
        );
        $this->addSql(
            'ALTER TABLE notification ' .
            'MODIFY event_type VARCHAR(80) NOT NULL, ' .
            'MODIFY category VARCHAR(40) NOT NULL, ' .
            'MODIFY severity VARCHAR(16) NOT NULL'
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql(
            'ALTER TABLE notification DROP event_type, DROP category, DROP severity'
        );
    }
}
