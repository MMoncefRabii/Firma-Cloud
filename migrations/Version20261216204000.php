<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261216204000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add created and updated timestamps to projects.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(
            "ALTER TABLE project " .
            "ADD created_at DATETIME DEFAULT NULL COMMENT '(DC2Type:datetime_immutable)', " .
            "ADD updated_at DATETIME DEFAULT NULL COMMENT '(DC2Type:datetime_immutable)'"
        );
        $this->addSql(
            'UPDATE project SET created_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP'
        );
        $this->addSql(
            "ALTER TABLE project " .
            "MODIFY created_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)', " .
            "MODIFY updated_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)'"
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE project DROP created_at, DROP updated_at');
    }
}
