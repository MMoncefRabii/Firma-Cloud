<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261215182649 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Require every project to have an owner.';
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(
            (int) $this->connection->fetchOne('SELECT COUNT(*) FROM project WHERE user_id IS NULL') > 0,
            'Cannot require project owners while projects without owners still exist. Assign their owners first.'
        );

        $this->addSql('ALTER TABLE project CHANGE user_id user_id INT NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE project CHANGE user_id user_id INT DEFAULT NULL');
    }
}
