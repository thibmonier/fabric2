<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261229110100 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'US-009 : échéances de facturation, alertes et seuils d\'alerte (tables lues et écrites en DBAL).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE echeance (id UUID NOT NULL, projet_id UUID NOT NULL, libelle VARCHAR(200) NOT NULL, date_prevue DATE NOT NULL, montant NUMERIC(14, 2) NOT NULL, statut VARCHAR(20) NOT NULL, date_facturation DATE DEFAULT NULL, source_id UUID NOT NULL, cle_source VARCHAR(100) NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX echeance_source_cle_uniq ON echeance (source_id, cle_source)');
        $this->addSql('CREATE INDEX echeance_projet_date_idx ON echeance (projet_id, date_prevue)');
        $this->addSql('ALTER TABLE echeance ADD CONSTRAINT echeance_projet_fk FOREIGN KEY (projet_id) REFERENCES projet (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE echeance ADD CONSTRAINT echeance_source_fk FOREIGN KEY (source_id) REFERENCES source (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE echeance ADD CONSTRAINT echeance_montant_chk CHECK (montant >= 0)');
        $this->addSql("ALTER TABLE echeance ADD CONSTRAINT echeance_statut_chk CHECK (statut IN ('prevue', 'a_facturer', 'facturee', 'encaissee'))");
        // Une échéance facturée ou encaissée a une date de facturation : la base refuse l'incohérence même hors import.
        $this->addSql("ALTER TABLE echeance ADD CONSTRAINT echeance_facturation_chk CHECK (statut NOT IN ('facturee', 'encaissee') OR date_facturation IS NOT NULL)");

        $this->addSql('CREATE TABLE alerte (id UUID NOT NULL, projet_id UUID NOT NULL, echeance_id UUID NOT NULL, regle VARCHAR(40) NOT NULL, niveau VARCHAR(10) NOT NULL, ouverte_le TIMESTAMP(0) WITH TIME ZONE NOT NULL, close_le TIMESTAMP(0) WITH TIME ZONE DEFAULT NULL, PRIMARY KEY (id))');
        $this->addSql('ALTER TABLE alerte ADD CONSTRAINT alerte_projet_fk FOREIGN KEY (projet_id) REFERENCES projet (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE alerte ADD CONSTRAINT alerte_echeance_fk FOREIGN KEY (echeance_id) REFERENCES echeance (id) ON DELETE CASCADE');
        $this->addSql("ALTER TABLE alerte ADD CONSTRAINT alerte_niveau_chk CHECK (niveau IN ('orange', 'rouge'))");
        // Une seule alerte ouverte par échéance et par règle : le recalcul la met à jour, il n'en empile pas.
        $this->addSql('CREATE UNIQUE INDEX alerte_ouverte_uniq ON alerte (echeance_id, regle) WHERE close_le IS NULL');
        $this->addSql('CREATE INDEX alerte_projet_idx ON alerte (projet_id)');

        $this->addSql('CREATE TABLE seuil (regle VARCHAR(40) NOT NULL, niveau VARCHAR(10) NOT NULL, jours SMALLINT NOT NULL, PRIMARY KEY (regle, niveau))');
        $this->addSql("ALTER TABLE seuil ADD CONSTRAINT seuil_jours_chk CHECK (jours > 0)");
        // CDC § 10 : à surveiller à 5 jours de retard, critique à 15.
        $this->addSql("INSERT INTO seuil (regle, niveau, jours) VALUES ('echeance_non_facturee', 'orange', 5), ('echeance_non_facturee', 'rouge', 15)");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE seuil');
        $this->addSql('DROP TABLE alerte');
        $this->addSql('DROP TABLE echeance');
    }
}
