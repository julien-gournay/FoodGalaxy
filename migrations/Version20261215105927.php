<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261215105927 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE opening_slot (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, day_of_week SMALLINT NOT NULL, opens_at VARCHAR(5) NOT NULL, closes_at VARCHAR(5) NOT NULL, restaurant_id INTEGER NOT NULL, CONSTRAINT FK_4A8BE64CB1E7706E FOREIGN KEY (restaurant_id) REFERENCES restaurant (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_4A8BE64CB1E7706E ON opening_slot (restaurant_id)');
        $this->addSql('ALTER TABLE customer_order ADD COLUMN status VARCHAR(255) DEFAULT \'pending\' NOT NULL');
        $this->addSql('ALTER TABLE customer_order ADD COLUMN note CLOB DEFAULT NULL');
        $this->addSql('ALTER TABLE customer_order ADD COLUMN prep_minutes INTEGER DEFAULT NULL');
        $this->addSql('ALTER TABLE customer_order ADD COLUMN accepted_at DATETIME DEFAULT NULL');
        $this->addSql('ALTER TABLE customer_order ADD COLUMN status_changed_at DATETIME DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE opening_slot');
        $this->addSql('CREATE TEMPORARY TABLE __temp__customer_order AS SELECT id, created_at, customer_id, restaurant_id FROM customer_order');
        $this->addSql('DROP TABLE customer_order');
        $this->addSql('CREATE TABLE customer_order (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, created_at DATETIME NOT NULL, customer_id INTEGER NOT NULL, restaurant_id INTEGER NOT NULL, CONSTRAINT FK_3B1CE6A39395C3F3 FOREIGN KEY (customer_id) REFERENCES app_user (id) NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_3B1CE6A3B1E7706E FOREIGN KEY (restaurant_id) REFERENCES restaurant (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('INSERT INTO customer_order (id, created_at, customer_id, restaurant_id) SELECT id, created_at, customer_id, restaurant_id FROM __temp__customer_order');
        $this->addSql('DROP TABLE __temp__customer_order');
        $this->addSql('CREATE INDEX IDX_3B1CE6A39395C3F3 ON customer_order (customer_id)');
        $this->addSql('CREATE INDEX IDX_3B1CE6A3B1E7706E ON customer_order (restaurant_id)');
    }
}
