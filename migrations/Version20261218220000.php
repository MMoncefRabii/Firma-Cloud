<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261218220000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Allow delivery addresses to be stored as up to 255 characters.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE commande MODIFY adresse_commande VARCHAR(255) NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE commande MODIFY adresse_commande VARCHAR(50) NOT NULL');
    }
}
