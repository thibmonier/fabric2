<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261228150000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Sessions serveur (PdoSessionHandler) dans PostgreSQL.';
    }

    public function up(Schema $schema): void
    {
        // Schéma imposé par PdoSessionHandler ; hors du modèle ORM (schema_filter dans doctrine.yaml).
        $this->addSql('CREATE TABLE sessions (sess_id VARCHAR(128) NOT NULL PRIMARY KEY, sess_data BYTEA NOT NULL, sess_lifetime INTEGER NOT NULL, sess_time INTEGER NOT NULL)');
        $this->addSql('CREATE INDEX sessions_sess_lifetime_idx ON sessions (sess_lifetime)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE sessions');
    }
}
