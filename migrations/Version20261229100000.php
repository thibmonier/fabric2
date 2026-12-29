<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261229100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'US-014 : fil de notes du projet (note, décision, action), colonne plein texte française et index GIN.';
    }

    public function up(Schema $schema): void
    {
        // Table lue et écrite en DBAL (colonne générée que l'ORM ne sait pas porter), exclue du schema_filter.
        $this->addSql('CREATE TABLE note (id UUID NOT NULL, projet_id UUID NOT NULL, type VARCHAR(20) NOT NULL, contenu TEXT NOT NULL, auteur VARCHAR(100) NOT NULL, cree_le TIMESTAMP(0) WITH TIME ZONE NOT NULL, responsable VARCHAR(100) DEFAULT NULL, echeance DATE DEFAULT NULL, recherche TSVECTOR GENERATED ALWAYS AS (to_tsvector(\'french\', contenu)) STORED, PRIMARY KEY (id))');
        $this->addSql('ALTER TABLE note ADD CONSTRAINT note_projet_fk FOREIGN KEY (projet_id) REFERENCES projet (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE note ADD CONSTRAINT note_type_chk CHECK (type IN (\'note\', \'decision\', \'action\'))');
        $this->addSql('ALTER TABLE note ADD CONSTRAINT note_contenu_chk CHECK (length(btrim(contenu)) > 0)');
        $this->addSql('ALTER TABLE note ADD CONSTRAINT note_action_chk CHECK (type = \'action\' OR (responsable IS NULL AND echeance IS NULL))');
        $this->addSql('CREATE INDEX note_projet_date_idx ON note (projet_id, cree_le)');
        $this->addSql('CREATE INDEX note_recherche_idx ON note USING GIN (recherche)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE note');
    }
}
