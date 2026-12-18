<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261218200000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Allow optional project infrastructure, configurable infrastructure reuse, and multiple task employees.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE infrastructures ADD reusable TINYINT(1) DEFAULT 0 NOT NULL');
        $this->addSql('ALTER TABLE project ADD infrastructure_id INT DEFAULT NULL');
        $this->addSql('CREATE INDEX IDX_2FB3D0EE243E7A84 ON project (infrastructure_id)');
        $this->addSql('ALTER TABLE project ADD CONSTRAINT FK_2FB3D0EE243E7A84 FOREIGN KEY (infrastructure_id) REFERENCES infrastructures (id) ON DELETE SET NULL');

        $this->addSql('CREATE TABLE task_employe (task_id INT NOT NULL, employe_id INT NOT NULL, INDEX IDX_E7E5F9538DB60186 (task_id), INDEX IDX_E7E5F9531B65292 (employe_id), PRIMARY KEY(task_id, employe_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('INSERT INTO task_employe (task_id, employe_id) SELECT id, employe_id FROM task WHERE employe_id IS NOT NULL');
        $this->addSql('ALTER TABLE task_employe ADD CONSTRAINT FK_E7E5F9538DB60186 FOREIGN KEY (task_id) REFERENCES task (id) ON DELETE CASCADE, ADD CONSTRAINT FK_E7E5F9531B65292 FOREIGN KEY (employe_id) REFERENCES employes (id) ON DELETE CASCADE');

        $this->addSql('ALTER TABLE task DROP FOREIGN KEY FK_527EDB251B65292');
        $this->addSql('DROP INDEX IDX_527EDB251B65292 ON task');
        $this->addSql('ALTER TABLE task DROP employe_id');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE task ADD employe_id INT DEFAULT NULL');
        $this->addSql('UPDATE task t INNER JOIN (SELECT task_id, MIN(employe_id) AS employe_id FROM task_employe GROUP BY task_id) te ON te.task_id = t.id SET t.employe_id = te.employe_id');
        $this->addSql('CREATE INDEX IDX_527EDB251B65292 ON task (employe_id)');
        $this->addSql('ALTER TABLE task ADD CONSTRAINT FK_527EDB251B65292 FOREIGN KEY (employe_id) REFERENCES employes (id)');
        $this->addSql('DROP TABLE task_employe');

        $this->addSql('ALTER TABLE project DROP FOREIGN KEY FK_2FB3D0EE243E7A84');
        $this->addSql('DROP INDEX IDX_2FB3D0EE243E7A84 ON project');
        $this->addSql('ALTER TABLE project DROP infrastructure_id');
        $this->addSql('ALTER TABLE infrastructures DROP reusable');
    }
}
