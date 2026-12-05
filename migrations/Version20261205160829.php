<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261205160829 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE artisan ADD nom_entreprise VARCHAR(150) NOT NULL, ADD specialite VARCHAR(100) NOT NULL, ADD bio LONGTEXT DEFAULT NULL, ADD ville VARCHAR(100) NOT NULL, ADD telephone VARCHAR(20) NOT NULL, ADD email VARCHAR(180) NOT NULL, ADD photo VARCHAR(255) DEFAULT NULL, ADD user_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE artisan ADD CONSTRAINT FK_3C600AD3A76ED395 FOREIGN KEY (user_id) REFERENCES user (id)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_3C600AD3A76ED395 ON artisan (user_id)');
        $this->addSql('ALTER TABLE `order` ADD reference VARCHAR(50) NOT NULL, ADD date_creation DATETIME NOT NULL, ADD date_debut DATETIME NOT NULL, ADD date_fin DATETIME NOT NULL, ADD statut VARCHAR(30) NOT NULL, ADD montant_total DOUBLE PRECISION NOT NULL, ADD client_id INT NOT NULL');
        $this->addSql('ALTER TABLE `order` ADD CONSTRAINT FK_F529939819EB6921 FOREIGN KEY (client_id) REFERENCES user (id)');
        $this->addSql('CREATE INDEX IDX_F529939819EB6921 ON `order` (client_id)');
        $this->addSql('ALTER TABLE order_item ADD quantite INT NOT NULL, ADD prix_unitaire DOUBLE PRECISION NOT NULL, ADD commande_id INT NOT NULL, ADD product_id INT NOT NULL');
        $this->addSql('ALTER TABLE order_item ADD CONSTRAINT FK_52EA1F0982EA2E54 FOREIGN KEY (commande_id) REFERENCES `order` (id)');
        $this->addSql('ALTER TABLE order_item ADD CONSTRAINT FK_52EA1F094584665A FOREIGN KEY (product_id) REFERENCES product (id)');
        $this->addSql('CREATE INDEX IDX_52EA1F0982EA2E54 ON order_item (commande_id)');
        $this->addSql('CREATE INDEX IDX_52EA1F094584665A ON order_item (product_id)');
        $this->addSql('ALTER TABLE user ADD nom VARCHAR(100) NOT NULL, ADD prenom VARCHAR(100) NOT NULL, ADD telephone VARCHAR(20) DEFAULT NULL, DROP is_verified');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE artisan DROP FOREIGN KEY FK_3C600AD3A76ED395');
        $this->addSql('DROP INDEX UNIQ_3C600AD3A76ED395 ON artisan');
        $this->addSql('ALTER TABLE artisan DROP nom_entreprise, DROP specialite, DROP bio, DROP ville, DROP telephone, DROP email, DROP photo, DROP user_id');
        $this->addSql('ALTER TABLE `order` DROP FOREIGN KEY FK_F529939819EB6921');
        $this->addSql('DROP INDEX IDX_F529939819EB6921 ON `order`');
        $this->addSql('ALTER TABLE `order` DROP reference, DROP date_creation, DROP date_debut, DROP date_fin, DROP statut, DROP montant_total, DROP client_id');
        $this->addSql('ALTER TABLE order_item DROP FOREIGN KEY FK_52EA1F0982EA2E54');
        $this->addSql('ALTER TABLE order_item DROP FOREIGN KEY FK_52EA1F094584665A');
        $this->addSql('DROP INDEX IDX_52EA1F0982EA2E54 ON order_item');
        $this->addSql('DROP INDEX IDX_52EA1F094584665A ON order_item');
        $this->addSql('ALTER TABLE order_item DROP quantite, DROP prix_unitaire, DROP commande_id, DROP product_id');
        $this->addSql('ALTER TABLE user ADD is_verified TINYINT NOT NULL, DROP nom, DROP prenom, DROP telephone');
    }
}
