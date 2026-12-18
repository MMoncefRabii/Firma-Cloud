<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261217150000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add estimated and actual hours to tasks.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(
            'ALTER TABLE task ADD estimated_hours DOUBLE PRECISION DEFAULT NULL, ' .
            'ADD actual_hours DOUBLE PRECISION DEFAULT NULL'
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE task DROP estimated_hours, DROP actual_hours');
    }
}
