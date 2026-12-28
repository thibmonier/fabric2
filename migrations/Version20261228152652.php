<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261228152652 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'US-002 : source, import, anomalie, client, projet, lot, collaborateur, temps (UNIQUE source_id + cle_source).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE anomalie (ligne INT NOT NULL, type VARCHAR(20) NOT NULL, message VARCHAR(500) NOT NULL, resolue BOOLEAN NOT NULL, id UUID NOT NULL, import_id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX anomalie_import_ligne_idx ON anomalie (import_id, ligne)');
        $this->addSql('CREATE INDEX IDX_715AA19CB6A263D9 ON anomalie (import_id)');
        $this->addSql('CREATE TABLE client (nom VARCHAR(200) NOT NULL, source_id UUID NOT NULL, cle_source VARCHAR(100) NOT NULL, id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX client_source_cle_uniq ON client (source_id, cle_source)');
        $this->addSql('CREATE TABLE collaborateur (code VARCHAR(200) NOT NULL, nom_affiche VARCHAR(200) NOT NULL, facturable BOOLEAN NOT NULL, capacite_hebdo_jours NUMERIC(8, 2) NOT NULL, source_id UUID NOT NULL, cle_source VARCHAR(100) NOT NULL, id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX collaborateur_source_cle_uniq ON collaborateur (source_id, cle_source)');
        $this->addSql('CREATE TABLE import (type_objet VARCHAR(20) NOT NULL, statut VARCHAR(10) NOT NULL, lignes INT NOT NULL, recu_le TIMESTAMP(0) WITH TIME ZONE NOT NULL, applique_le TIMESTAMP(0) WITH TIME ZONE DEFAULT NULL, id UUID NOT NULL, source_id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX import_recu_le_idx ON import (recu_le)');
        $this->addSql('CREATE INDEX IDX_9D4ECE1D953C1C61 ON import (source_id)');
        $this->addSql('CREATE TABLE lot (libelle VARCHAR(200) NOT NULL, budget_jours NUMERIC(8, 2) DEFAULT NULL, source_id UUID NOT NULL, cle_source VARCHAR(100) NOT NULL, id UUID NOT NULL, projet_id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX lot_source_cle_uniq ON lot (source_id, cle_source)');
        $this->addSql('CREATE INDEX IDX_B81291BC18272 ON lot (projet_id)');
        $this->addSql('CREATE TABLE projet (code VARCHAR(200) NOT NULL, nom VARCHAR(200) NOT NULL, type VARCHAR(10) NOT NULL, chef_projet_code VARCHAR(40) NOT NULL, montant_contrat NUMERIC(14, 2) DEFAULT NULL, debut DATE DEFAULT NULL, fin_prevue DATE DEFAULT NULL, source_id UUID NOT NULL, cle_source VARCHAR(100) NOT NULL, id UUID NOT NULL, client_id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX projet_chef_projet_idx ON projet (chef_projet_code)');
        $this->addSql('CREATE UNIQUE INDEX projet_source_cle_uniq ON projet (source_id, cle_source)');
        $this->addSql('CREATE INDEX IDX_50159CA919EB6921 ON projet (client_id)');
        $this->addSql('CREATE TABLE source (code VARCHAR(40) NOT NULL, libelle VARCHAR(120) NOT NULL, id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_5F8A7F7377153098 ON source (code)');
        $this->addSql('CREATE TABLE temps (projet_id UUID NOT NULL, lot_id UUID DEFAULT NULL, jour DATE NOT NULL, jours NUMERIC(8, 2) NOT NULL, facturable BOOLEAN NOT NULL, source_id UUID NOT NULL, cle_source VARCHAR(100) NOT NULL, id UUID NOT NULL, collaborateur_id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX temps_projet_jour_idx ON temps (projet_id, jour)');
        $this->addSql('CREATE INDEX temps_collaborateur_jour_idx ON temps (collaborateur_id, jour)');
        $this->addSql('CREATE UNIQUE INDEX temps_source_cle_uniq ON temps (source_id, cle_source)');
        $this->addSql('CREATE INDEX IDX_60B4B720A848E3B1 ON temps (collaborateur_id)');
        $this->addSql('ALTER TABLE anomalie ADD CONSTRAINT FK_715AA19CB6A263D9 FOREIGN KEY (import_id) REFERENCES import (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE import ADD CONSTRAINT FK_9D4ECE1D953C1C61 FOREIGN KEY (source_id) REFERENCES source (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE lot ADD CONSTRAINT FK_B81291BC18272 FOREIGN KEY (projet_id) REFERENCES projet (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE projet ADD CONSTRAINT FK_50159CA919EB6921 FOREIGN KEY (client_id) REFERENCES client (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE temps ADD CONSTRAINT FK_60B4B720A848E3B1 FOREIGN KEY (collaborateur_id) REFERENCES collaborateur (id) ON DELETE RESTRICT');

        // shortcut: clés étrangères entre modules (Deptrac interdit Domain → Domain, donc absentes du mapping ORM) ajoutées à la
        // main ; un futur `migrations:diff` les proposera en suppression, à refuser (testées par SchemaImportTest).
        foreach (['client', 'projet', 'lot', 'collaborateur', 'temps'] as $table) {
            $this->addSql(\sprintf('ALTER TABLE %1$s ADD CONSTRAINT %1$s_source_fk FOREIGN KEY (source_id) REFERENCES source (id) ON DELETE RESTRICT', $table));
        }
        $this->addSql('ALTER TABLE temps ADD CONSTRAINT temps_projet_fk FOREIGN KEY (projet_id) REFERENCES projet (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE temps ADD CONSTRAINT temps_lot_fk FOREIGN KEY (lot_id) REFERENCES lot (id) ON DELETE RESTRICT');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE temps DROP CONSTRAINT temps_lot_fk');
        $this->addSql('ALTER TABLE temps DROP CONSTRAINT temps_projet_fk');
        foreach (['temps', 'collaborateur', 'lot', 'projet', 'client'] as $table) {
            $this->addSql(\sprintf('ALTER TABLE %1$s DROP CONSTRAINT %1$s_source_fk', $table));
        }
        $this->addSql('ALTER TABLE anomalie DROP CONSTRAINT FK_715AA19CB6A263D9');
        $this->addSql('ALTER TABLE import DROP CONSTRAINT FK_9D4ECE1D953C1C61');
        $this->addSql('ALTER TABLE lot DROP CONSTRAINT FK_B81291BC18272');
        $this->addSql('ALTER TABLE projet DROP CONSTRAINT FK_50159CA919EB6921');
        $this->addSql('ALTER TABLE temps DROP CONSTRAINT FK_60B4B720A848E3B1');
        $this->addSql('DROP TABLE anomalie');
        $this->addSql('DROP TABLE client');
        $this->addSql('DROP TABLE collaborateur');
        $this->addSql('DROP TABLE import');
        $this->addSql('DROP TABLE lot');
        $this->addSql('DROP TABLE projet');
        $this->addSql('DROP TABLE source');
        $this->addSql('DROP TABLE temps');
    }
}
