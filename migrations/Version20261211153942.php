<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Table des cartes cadeaux : index unique sur le code public, index composite
 * (status, send_at) pour la recherche des cartes à envoyer.
 */
final class Version20261211153942 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Crée la table gift_card.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE gift_card (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, code VARCHAR(12) NOT NULL, theme VARCHAR(20) NOT NULL, amount INTEGER NOT NULL, recipient_first_name VARCHAR(80) NOT NULL, recipient_email VARCHAR(180) NOT NULL, sender_name VARCHAR(80) NOT NULL, tone VARCHAR(20) NOT NULL, extra_detail CLOB DEFAULT NULL, message CLOB NOT NULL, status VARCHAR(20) NOT NULL, send_at DATETIME DEFAULT NULL, sent_at DATETIME DEFAULT NULL, created_at DATETIME NOT NULL)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_E4696A8E77153098 ON gift_card (code)');
        $this->addSql('CREATE INDEX idx_gift_card_due ON gift_card (status, send_at)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE gift_card');
    }
}
