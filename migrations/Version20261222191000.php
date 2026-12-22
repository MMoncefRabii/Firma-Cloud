<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261222191000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Persist user carts and link notifications to marketplace products.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(
            "UPDATE notification SET severity = CASE " .
            "WHEN severity IN ('info', 'success', 'warning') THEN 'medium' ELSE severity END"
        );
        $this->addSql('ALTER TABLE notification ADD product_id INT DEFAULT NULL');
        $this->addSql(
            'ALTER TABLE notification ADD CONSTRAINT FK_NOTIFICATION_PRODUCT ' .
            'FOREIGN KEY (product_id) REFERENCES produit (id) ON DELETE SET NULL'
        );
        $this->addSql('CREATE INDEX IDX_NOTIFICATION_PRODUCT ON notification (product_id)');
        $this->addSql('ALTER TABLE produit ADD stock_zero_notified TINYINT(1) DEFAULT 0 NOT NULL');
        $this->addSql(
            'CREATE TABLE cart_item (' .
            'id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, product_id INT NOT NULL, ' .
            'quantity INT NOT NULL, low_stock_notified TINYINT(1) NOT NULL, ' .
            'UNIQUE INDEX uniq_cart_item_user_product (user_id, product_id), ' .
            'INDEX IDX_CART_ITEM_PRODUCT (product_id), PRIMARY KEY(id)' .
            ') DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB'
        );
        $this->addSql(
            'ALTER TABLE cart_item ADD CONSTRAINT FK_CART_ITEM_USER ' .
            'FOREIGN KEY (user_id) REFERENCES `user` (id) ON DELETE CASCADE'
        );
        $this->addSql(
            'ALTER TABLE cart_item ADD CONSTRAINT FK_CART_ITEM_PRODUCT ' .
            'FOREIGN KEY (product_id) REFERENCES produit (id) ON DELETE CASCADE'
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE cart_item');
        $this->addSql('ALTER TABLE notification DROP FOREIGN KEY FK_NOTIFICATION_PRODUCT');
        $this->addSql('DROP INDEX IDX_NOTIFICATION_PRODUCT ON notification');
        $this->addSql('ALTER TABLE notification DROP product_id');
        $this->addSql('ALTER TABLE produit DROP stock_zero_notified');
    }
}
