<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261218170000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Remove the persisted equipment availability flag in favor of calculating it from confirmed reservations.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE equipements DROP is_available');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE equipements ADD is_available TINYINT(1) DEFAULT 1 NOT NULL');
    }
}
