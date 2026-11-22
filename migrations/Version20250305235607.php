<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250305235607 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE collaborateur (id INT AUTO_INCREMENT NOT NULL, nom_collaborateur VARCHAR(20) NOT NULL, prenom_collaborateur VARCHAR(20) NOT NULL, email_collaborateur VARCHAR(30) NOT NULL, telephone_collaborateur VARCHAR(20) NOT NULL, adresse_collaborateur VARCHAR(50) NOT NULL, type_collaborateur VARCHAR(30) NOT NULL, image VARCHAR(255) DEFAULT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE commande (id INT AUTO_INCREMENT NOT NULL, id_acheteur_id INT NOT NULL, etat_commande VARCHAR(25) NOT NULL, date_commande DATE NOT NULL, adresse_commande VARCHAR(50) NOT NULL, mode_paiement VARCHAR(50) NOT NULL, INDEX IDX_6EEAA67D8EB576A8 (id_acheteur_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE commande_produit (id INT AUTO_INCREMENT NOT NULL, id_commande_id INT NOT NULL, id_produit_id INT NOT NULL, quantite_commande_produit INT NOT NULL, prix_commande_produit DOUBLE PRECISION NOT NULL, INDEX IDX_DF1E9E879AF8E3A3 (id_commande_id), INDEX IDX_DF1E9E87AABEFE2C (id_produit_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE depenses (id INT AUTO_INCREMENT NOT NULL, id_production_id INT NOT NULL, type_depense VARCHAR(25) NOT NULL, date_depense DATE NOT NULL, description_depense VARCHAR(255) NOT NULL, montant_depense DOUBLE PRECISION NOT NULL, INDEX IDX_EE350ECB52EEC51A (id_production_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE employes (id INT AUTO_INCREMENT NOT NULL, id_user_id INT NOT NULL, nom_employe VARCHAR(2048) NOT NULL, prenom_employe VARCHAR(2048) NOT NULL, sexe_employe VARCHAR(20) NOT NULL, image VARCHAR(255) DEFAULT NULL, date_naissance_employe DATE NOT NULL, date_embauche DATE NOT NULL, salaire DOUBLE PRECISION NOT NULL, fonction VARCHAR(20) NOT NULL, INDEX IDX_A94BC0F079F37AE5 (id_user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE equipements (id INT AUTO_INCREMENT NOT NULL, id_user_p_id INT NOT NULL, name VARCHAR(50) NOT NULL, description_e VARCHAR(255) NOT NULL, price_per_day DOUBLE PRECISION NOT NULL, is_available TINYINT(1) NOT NULL, etat VARCHAR(100) NOT NULL, localisation VARCHAR(255) NOT NULL, image_path VARCHAR(255) NOT NULL, INDEX IDX_3F02D86B29CF934C (id_user_p_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE infrastructures (id INT AUTO_INCREMENT NOT NULL, id_user_id INT NOT NULL, nom_infrastructure VARCHAR(25) NOT NULL, type_infrastructure VARCHAR(25) NOT NULL, description_infrastructure VARCHAR(255) NOT NULL, etat_infrastructure VARCHAR(50) NOT NULL, INDEX IDX_EBD075FE79F37AE5 (id_user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE maintenances (id INT AUTO_INCREMENT NOT NULL, infrastructure_id INT NOT NULL, nom_maintenance VARCHAR(50) NOT NULL, type_maintenance VARCHAR(50) NOT NULL, date_maintenance DATETIME NOT NULL, description_maintenance VARCHAR(255) NOT NULL, etat_maintenance VARCHAR(50) NOT NULL, cout_maintenance DOUBLE PRECISION NOT NULL, INDEX IDX_C2F7112F243E7A84 (infrastructure_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE notification (id INT AUTO_INCREMENT NOT NULL, user_id INT DEFAULT NULL, reservation_id INT DEFAULT NULL, message VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', viewed TINYINT(1) NOT NULL, INDEX IDX_BF5476CAA76ED395 (user_id), INDEX IDX_BF5476CAB83297E7 (reservation_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE operation (id INT AUTO_INCREMENT NOT NULL, id_revenu_id INT DEFAULT NULL, id_depense_id INT DEFAULT NULL, moyen VARCHAR(30) NOT NULL, statut VARCHAR(30) NOT NULL, description VARCHAR(30) NOT NULL, date_operation DATE NOT NULL, UNIQUE INDEX UNIQ_1981A66D1400135D (id_revenu_id), UNIQUE INDEX UNIQ_1981A66DE45295B4 (id_depense_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE productions (id INT AUTO_INCREMENT NOT NULL, ressource_id INT NOT NULL, nom_production VARCHAR(25) NOT NULL, date_production DATE NOT NULL, quantite_production INT NOT NULL, qualite_production VARCHAR(25) NOT NULL, type_production VARCHAR(20) NOT NULL, INDEX IDX_BBD7C0C2FC6CD52A (ressource_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE produit (id INT AUTO_INCREMENT NOT NULL, id_vendeur_id INT NOT NULL, nom_produit VARCHAR(25) NOT NULL, description_produit VARCHAR(255) NOT NULL, categorie_commande VARCHAR(25) NOT NULL, prix_unitaire DOUBLE PRECISION NOT NULL, quantite_produit INT NOT NULL, unite_quantite_commande VARCHAR(10) NOT NULL, image VARCHAR(255) NOT NULL, INDEX IDX_29A5EC2720068689 (id_vendeur_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE project (id INT AUTO_INCREMENT NOT NULL, user_id INT DEFAULT NULL, name VARCHAR(255) NOT NULL, budget DOUBLE PRECISION NOT NULL, start_date DATETIME NOT NULL, end_date DATETIME DEFAULT NULL, deadline DATETIME NOT NULL, state INT NOT NULL, description VARCHAR(255) DEFAULT NULL, INDEX IDX_2FB3D0EEA76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE reservations (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, equipement_id INT NOT NULL, date_debut DATE NOT NULL, date_fin DATE NOT NULL, prix_total DOUBLE PRECISION NOT NULL, status VARCHAR(25) NOT NULL, INDEX IDX_4DA239A76ED395 (user_id), INDEX IDX_4DA239806F0F5C (equipement_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE reset_password_request (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, selector VARCHAR(20) NOT NULL, hashed_token VARCHAR(100) NOT NULL, requested_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', expires_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_7CE748AA76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE ressources (id INT AUTO_INCREMENT NOT NULL, id_user_id INT NOT NULL, nom_ressource VARCHAR(25) NOT NULL, image VARCHAR(255) DEFAULT NULL, type_ressource VARCHAR(20) NOT NULL, region_ressource VARCHAR(20) NOT NULL, etat_ressource VARCHAR(20) NOT NULL, age_ressource INT NOT NULL, categorie_ressource VARCHAR(20) NOT NULL, INDEX IDX_6A2CD5C779F37AE5 (id_user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE revenus (id INT AUTO_INCREMENT NOT NULL, id_production_id INT NOT NULL, type_revenu VARCHAR(25) NOT NULL, date_revenu DATE NOT NULL, description_revenu VARCHAR(255) NOT NULL, montant_revenu DOUBLE PRECISION NOT NULL, INDEX IDX_1DC5D9D452EEC51A (id_production_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE task (id INT AUTO_INCREMENT NOT NULL, project_id INT NOT NULL, employe_id INT DEFAULT NULL, state INT NOT NULL, priority INT NOT NULL, type INT NOT NULL, start_date DATETIME DEFAULT NULL, end_date DATETIME DEFAULT NULL, name VARCHAR(255) NOT NULL, description VARCHAR(255) DEFAULT NULL, INDEX IDX_527EDB25166D1F9C (project_id), INDEX IDX_527EDB251B65292 (employe_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE `user` (id INT AUTO_INCREMENT NOT NULL, google_id VARCHAR(255) DEFAULT NULL, email VARCHAR(180) NOT NULL, roles JSON NOT NULL, password VARCHAR(255) DEFAULT NULL, is_verified TINYINT(1) NOT NULL, is_banned TINYINT(1) NOT NULL, is_online TINYINT(1) NOT NULL, is_archived TINYINT(1) NOT NULL, username VARCHAR(50) NOT NULL, surname_user VARCHAR(50) NOT NULL, user_date_born DATE DEFAULT NULL, user_phone VARCHAR(20) DEFAULT NULL, user_address VARCHAR(255) DEFAULT NULL, UNIQUE INDEX UNIQ_IDENTIFIER_EMAIL (email), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE messenger_messages (id BIGINT AUTO_INCREMENT NOT NULL, body LONGTEXT NOT NULL, headers LONGTEXT NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', available_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', delivered_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_75EA56E0FB7336F0 (queue_name), INDEX IDX_75EA56E0E3BD61CE (available_at), INDEX IDX_75EA56E016BA31DB (delivered_at), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE commande ADD CONSTRAINT FK_6EEAA67D8EB576A8 FOREIGN KEY (id_acheteur_id) REFERENCES `user` (id)');
        $this->addSql('ALTER TABLE commande_produit ADD CONSTRAINT FK_DF1E9E879AF8E3A3 FOREIGN KEY (id_commande_id) REFERENCES commande (id)');
        $this->addSql('ALTER TABLE commande_produit ADD CONSTRAINT FK_DF1E9E87AABEFE2C FOREIGN KEY (id_produit_id) REFERENCES produit (id)');
        $this->addSql('ALTER TABLE depenses ADD CONSTRAINT FK_EE350ECB52EEC51A FOREIGN KEY (id_production_id) REFERENCES productions (id)');
        $this->addSql('ALTER TABLE employes ADD CONSTRAINT FK_A94BC0F079F37AE5 FOREIGN KEY (id_user_id) REFERENCES `user` (id)');
        $this->addSql('ALTER TABLE equipements ADD CONSTRAINT FK_3F02D86B29CF934C FOREIGN KEY (id_user_p_id) REFERENCES `user` (id)');
        $this->addSql('ALTER TABLE infrastructures ADD CONSTRAINT FK_EBD075FE79F37AE5 FOREIGN KEY (id_user_id) REFERENCES `user` (id)');
        $this->addSql('ALTER TABLE maintenances ADD CONSTRAINT FK_C2F7112F243E7A84 FOREIGN KEY (infrastructure_id) REFERENCES infrastructures (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE notification ADD CONSTRAINT FK_BF5476CAA76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id)');
        $this->addSql('ALTER TABLE notification ADD CONSTRAINT FK_BF5476CAB83297E7 FOREIGN KEY (reservation_id) REFERENCES reservations (id)');
        $this->addSql('ALTER TABLE operation ADD CONSTRAINT FK_1981A66D1400135D FOREIGN KEY (id_revenu_id) REFERENCES revenus (id)');
        $this->addSql('ALTER TABLE operation ADD CONSTRAINT FK_1981A66DE45295B4 FOREIGN KEY (id_depense_id) REFERENCES depenses (id)');
        $this->addSql('ALTER TABLE productions ADD CONSTRAINT FK_BBD7C0C2FC6CD52A FOREIGN KEY (ressource_id) REFERENCES ressources (id)');
        $this->addSql('ALTER TABLE produit ADD CONSTRAINT FK_29A5EC2720068689 FOREIGN KEY (id_vendeur_id) REFERENCES `user` (id)');
        $this->addSql('ALTER TABLE project ADD CONSTRAINT FK_2FB3D0EEA76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id)');
        $this->addSql('ALTER TABLE reservations ADD CONSTRAINT FK_4DA239A76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id)');
        $this->addSql('ALTER TABLE reservations ADD CONSTRAINT FK_4DA239806F0F5C FOREIGN KEY (equipement_id) REFERENCES equipements (id)');
        $this->addSql('ALTER TABLE reset_password_request ADD CONSTRAINT FK_7CE748AA76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id)');
        $this->addSql('ALTER TABLE ressources ADD CONSTRAINT FK_6A2CD5C779F37AE5 FOREIGN KEY (id_user_id) REFERENCES `user` (id)');
        $this->addSql('ALTER TABLE revenus ADD CONSTRAINT FK_1DC5D9D452EEC51A FOREIGN KEY (id_production_id) REFERENCES productions (id)');
        $this->addSql('ALTER TABLE task ADD CONSTRAINT FK_527EDB25166D1F9C FOREIGN KEY (project_id) REFERENCES project (id)');
        $this->addSql('ALTER TABLE task ADD CONSTRAINT FK_527EDB251B65292 FOREIGN KEY (employe_id) REFERENCES employes (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE commande DROP FOREIGN KEY FK_6EEAA67D8EB576A8');
        $this->addSql('ALTER TABLE commande_produit DROP FOREIGN KEY FK_DF1E9E879AF8E3A3');
        $this->addSql('ALTER TABLE commande_produit DROP FOREIGN KEY FK_DF1E9E87AABEFE2C');
        $this->addSql('ALTER TABLE depenses DROP FOREIGN KEY FK_EE350ECB52EEC51A');
        $this->addSql('ALTER TABLE employes DROP FOREIGN KEY FK_A94BC0F079F37AE5');
        $this->addSql('ALTER TABLE equipements DROP FOREIGN KEY FK_3F02D86B29CF934C');
        $this->addSql('ALTER TABLE infrastructures DROP FOREIGN KEY FK_EBD075FE79F37AE5');
        $this->addSql('ALTER TABLE maintenances DROP FOREIGN KEY FK_C2F7112F243E7A84');
        $this->addSql('ALTER TABLE notification DROP FOREIGN KEY FK_BF5476CAA76ED395');
        $this->addSql('ALTER TABLE notification DROP FOREIGN KEY FK_BF5476CAB83297E7');
        $this->addSql('ALTER TABLE operation DROP FOREIGN KEY FK_1981A66D1400135D');
        $this->addSql('ALTER TABLE operation DROP FOREIGN KEY FK_1981A66DE45295B4');
        $this->addSql('ALTER TABLE productions DROP FOREIGN KEY FK_BBD7C0C2FC6CD52A');
        $this->addSql('ALTER TABLE produit DROP FOREIGN KEY FK_29A5EC2720068689');
        $this->addSql('ALTER TABLE project DROP FOREIGN KEY FK_2FB3D0EEA76ED395');
        $this->addSql('ALTER TABLE reservations DROP FOREIGN KEY FK_4DA239A76ED395');
        $this->addSql('ALTER TABLE reservations DROP FOREIGN KEY FK_4DA239806F0F5C');
        $this->addSql('ALTER TABLE reset_password_request DROP FOREIGN KEY FK_7CE748AA76ED395');
        $this->addSql('ALTER TABLE ressources DROP FOREIGN KEY FK_6A2CD5C779F37AE5');
        $this->addSql('ALTER TABLE revenus DROP FOREIGN KEY FK_1DC5D9D452EEC51A');
        $this->addSql('ALTER TABLE task DROP FOREIGN KEY FK_527EDB25166D1F9C');
        $this->addSql('ALTER TABLE task DROP FOREIGN KEY FK_527EDB251B65292');
        $this->addSql('DROP TABLE collaborateur');
        $this->addSql('DROP TABLE commande');
        $this->addSql('DROP TABLE commande_produit');
        $this->addSql('DROP TABLE depenses');
        $this->addSql('DROP TABLE employes');
        $this->addSql('DROP TABLE equipements');
        $this->addSql('DROP TABLE infrastructures');
        $this->addSql('DROP TABLE maintenances');
        $this->addSql('DROP TABLE notification');
        $this->addSql('DROP TABLE operation');
        $this->addSql('DROP TABLE productions');
        $this->addSql('DROP TABLE produit');
        $this->addSql('DROP TABLE project');
        $this->addSql('DROP TABLE reservations');
        $this->addSql('DROP TABLE reset_password_request');
        $this->addSql('DROP TABLE ressources');
        $this->addSql('DROP TABLE revenus');
        $this->addSql('DROP TABLE task');
        $this->addSql('DROP TABLE `user`');
        $this->addSql('DROP TABLE messenger_messages');
    }
}
