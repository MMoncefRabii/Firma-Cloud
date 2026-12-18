<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261218190000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add collaborator lifecycle and project/investment associations, and create investments.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("ALTER TABLE collaborateur ADD created_at DATETIME DEFAULT NULL COMMENT '(DC2Type:datetime_immutable)', ADD active TINYINT(1) DEFAULT 1 NOT NULL");
        $this->addSql('UPDATE collaborateur SET created_at = CURRENT_TIMESTAMP WHERE created_at IS NULL');
        $this->addSql("ALTER TABLE collaborateur MODIFY created_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)'");

        $this->addSql("CREATE TABLE investment (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(120) NOT NULL, amount DOUBLE PRECISION NOT NULL, investment_date DATE NOT NULL, description VARCHAR(255) DEFAULT NULL, created_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)', PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB");

        $this->addSql('CREATE TABLE project_collaborateur (project_id INT NOT NULL, collaborateur_id INT NOT NULL, INDEX IDX_A39D2BD5166D1F9C (project_id), INDEX IDX_A39D2BD5A848E3B1 (collaborateur_id), PRIMARY KEY(project_id, collaborateur_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE project_collaborateur ADD CONSTRAINT FK_A39D2BD5166D1F9C FOREIGN KEY (project_id) REFERENCES project (id) ON DELETE CASCADE, ADD CONSTRAINT FK_A39D2BD5A848E3B1 FOREIGN KEY (collaborateur_id) REFERENCES collaborateur (id) ON DELETE CASCADE');

        $this->addSql('CREATE TABLE investment_collaborateur (investment_id INT NOT NULL, collaborateur_id INT NOT NULL, INDEX IDX_4B80BA8D6E1B4FD5 (investment_id), INDEX IDX_4B80BA8DA848E3B1 (collaborateur_id), PRIMARY KEY(investment_id, collaborateur_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE investment_collaborateur ADD CONSTRAINT FK_4B80BA8D6E1B4FD5 FOREIGN KEY (investment_id) REFERENCES investment (id) ON DELETE CASCADE, ADD CONSTRAINT FK_4B80BA8DA848E3B1 FOREIGN KEY (collaborateur_id) REFERENCES collaborateur (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE investment_collaborateur');
        $this->addSql('DROP TABLE project_collaborateur');
        $this->addSql('DROP TABLE investment');
        $this->addSql('ALTER TABLE collaborateur DROP created_at, DROP active');
    }
}
