<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250730023948 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE cart CHANGE updated_at updated_at DATETIME DEFAULT NULL');
        #$this->addSql('ALTER TABLE cart_item RENAME INDEX idx_f0fe25274584665a TO IDX_F0FE2527F347EFB');
        // 1. Supprimer la contrainte étrangère
        $this->addSql('ALTER TABLE cart_item DROP FOREIGN KEY FK_F0FE25274584665A');

// 2. Supprimer l’index associé
        $this->addSql('DROP INDEX IDX_F0FE25274584665A ON cart_item');

// 3. (facultatif) Recréer l’index avec le nom voulu
        $this->addSql('CREATE INDEX IDX_F0FE2527F347EFB ON cart_item (produit_id)');

// 4. (facultatif) Recréer la clé étrangère si nécessaire
        $this->addSql('ALTER TABLE cart_item ADD CONSTRAINT FK_F0FE2527F347EFB FOREIGN KEY (produit_id) REFERENCES produit(id)');
        $this->addSql('ALTER TABLE categorie CHANGE description description VARCHAR(500) DEFAULT NULL');
        $this->addSql('ALTER TABLE `order` CHANGE reference reference VARCHAR(255) DEFAULT NULL, CHANGE delivery_address delivery_address VARCHAR(255) DEFAULT NULL, CHANGE billing_address billing_address VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE order_item CHANGE quantity quantite INT NOT NULL, CHANGE unit_price unit_prix DOUBLE PRECISION NOT NULL');
        $this->addSql('ALTER TABLE produit CHANGE image image VARCHAR(255) DEFAULT NULL, CHANGE created_at created_at DATETIME NOT NULL, CHANGE updated_at updated_at DATETIME NOT NULL');
        $this->addSql('ALTER TABLE user CHANGE roles roles JSON NOT NULL');
        $this->addSql('ALTER TABLE messenger_messages CHANGE delivered_at delivered_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\'');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE cart CHANGE updated_at updated_at DATETIME DEFAULT \'NULL\'');
        $this->addSql('ALTER TABLE cart_item RENAME INDEX idx_f0fe2527f347efb TO IDX_F0FE25274584665A');
        $this->addSql('ALTER TABLE categorie CHANGE description description VARCHAR(500) DEFAULT \'NULL\'');
        $this->addSql('ALTER TABLE messenger_messages CHANGE delivered_at delivered_at DATETIME DEFAULT \'NULL\' COMMENT \'(DC2Type:datetime_immutable)\'');
        $this->addSql('ALTER TABLE `order` CHANGE reference reference VARCHAR(255) DEFAULT \'NULL\', CHANGE delivery_address delivery_address VARCHAR(255) DEFAULT \'NULL\', CHANGE billing_address billing_address VARCHAR(255) DEFAULT \'NULL\'');
        $this->addSql('ALTER TABLE order_item CHANGE quantite quantity INT NOT NULL, CHANGE unit_prix unit_price DOUBLE PRECISION NOT NULL');
        $this->addSql('ALTER TABLE produit CHANGE image image VARCHAR(255) DEFAULT \'NULL\', CHANGE created_at created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', CHANGE updated_at updated_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\'');
        $this->addSql('ALTER TABLE user CHANGE roles roles LONGTEXT NOT NULL COLLATE `utf8mb4_bin`');
    }
}
