<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261216200000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add account lifecycle status and timestamps, retaining shared records safely.';
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(
            (int) $this->connection->fetchOne(
                'SELECT COUNT(*) FROM `user` WHERE is_banned = 1 AND is_archived = 1'
            ) > 0,
            'Some accounts are both banned and archived. Resolve their status before migrating.'
        );

        $this->addSql(
            "ALTER TABLE `user` ADD account_status VARCHAR(16) DEFAULT NULL, " .
            "ADD archived_at DATETIME DEFAULT NULL COMMENT '(DC2Type:datetime_immutable)', " .
            "ADD created_at DATETIME DEFAULT NULL COMMENT '(DC2Type:datetime_immutable)', " .
            "ADD updated_at DATETIME DEFAULT NULL COMMENT '(DC2Type:datetime_immutable)'"
        );
        $this->addSql(
            "UPDATE `user` SET account_status = CASE " .
            "WHEN is_banned = 1 THEN 'banned' WHEN is_archived = 1 THEN 'archived' ELSE 'active' END, " .
            "archived_at = CASE WHEN is_archived = 1 THEN CURRENT_TIMESTAMP ELSE NULL END, " .
            "created_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP"
        );
        $this->addSql(
            "ALTER TABLE `user` MODIFY account_status VARCHAR(16) NOT NULL, " .
            "MODIFY created_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)', " .
            "MODIFY updated_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)'"
        );
        $this->addSql('ALTER TABLE `user` DROP is_banned, DROP is_archived');

        $this->addSql('ALTER TABLE notification DROP FOREIGN KEY FK_BF5476CAA76ED395');
        $this->addSql(
            'ALTER TABLE notification ADD CONSTRAINT FK_BF5476CAA76ED395 ' .
            'FOREIGN KEY (user_id) REFERENCES `user` (id) ON DELETE CASCADE'
        );
        $this->addSql('ALTER TABLE reset_password_request DROP FOREIGN KEY FK_7CE748AA76ED395');
        $this->addSql(
            'ALTER TABLE reset_password_request ADD CONSTRAINT FK_7CE748AA76ED395 ' .
            'FOREIGN KEY (user_id) REFERENCES `user` (id) ON DELETE CASCADE'
        );
        $this->addSql(
            'CREATE TABLE archived_account_purge_file (' .
            'relative_path VARCHAR(255) NOT NULL, PRIMARY KEY(relative_path)' .
            ') DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB'
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE archived_account_purge_file');

        $this->addSql('ALTER TABLE notification DROP FOREIGN KEY FK_BF5476CAA76ED395');
        $this->addSql(
            'ALTER TABLE notification ADD CONSTRAINT FK_BF5476CAA76ED395 ' .
            'FOREIGN KEY (user_id) REFERENCES `user` (id)'
        );
        $this->addSql('ALTER TABLE reset_password_request DROP FOREIGN KEY FK_7CE748AA76ED395');
        $this->addSql(
            'ALTER TABLE reset_password_request ADD CONSTRAINT FK_7CE748AA76ED395 ' .
            'FOREIGN KEY (user_id) REFERENCES `user` (id)'
        );

        $this->addSql(
            'ALTER TABLE `user` ADD is_banned TINYINT(1) NOT NULL DEFAULT 0, ' .
            'ADD is_archived TINYINT(1) NOT NULL DEFAULT 0'
        );
        $this->addSql(
            "UPDATE `user` SET is_banned = CASE WHEN account_status = 'banned' THEN 1 ELSE 0 END, " .
            "is_archived = CASE WHEN account_status IN ('archived', 'deleted') THEN 1 ELSE 0 END"
        );
        $this->addSql(
            'ALTER TABLE `user` DROP account_status, DROP archived_at, DROP created_at, DROP updated_at'
        );
    }
}
