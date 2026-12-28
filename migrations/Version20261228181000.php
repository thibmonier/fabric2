<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261228181000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'US-006 : budget révisé du projet, reste_a_faire (ajout seul) et fait_quotidien_projet (ADR-003).';
    }

    // Les colonnes de coût, de CA produit et de facturé de l'ERD arrivent avec les stories qui les calculent (US-008).
    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE projet ADD budget_jours_revise NUMERIC(8, 2) DEFAULT NULL');

        $this->addSql('CREATE TABLE reste_a_faire (id UUID NOT NULL, lot_id UUID NOT NULL, profil_code VARCHAR(60) DEFAULT NULL, jours NUMERIC(8, 2) NOT NULL, commentaire VARCHAR(500) DEFAULT NULL, saisi_par VARCHAR(100) NOT NULL, saisi_le TIMESTAMP(0) WITH TIME ZONE NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX reste_a_faire_lot_saisi_idx ON reste_a_faire (lot_id, saisi_le DESC)');
        $this->addSql('ALTER TABLE reste_a_faire ADD CONSTRAINT reste_a_faire_lot_fk FOREIGN KEY (lot_id) REFERENCES lot (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE reste_a_faire ADD CONSTRAINT reste_a_faire_jours_chk CHECK (jours >= 0)');
        // Ajout seul : l'historique des saisies (auteur, date) ne se réécrit pas.
        $this->addSql("CREATE FUNCTION reste_a_faire_ajout_seul() RETURNS trigger LANGUAGE plpgsql AS \$\$ BEGIN RAISE EXCEPTION 'reste_a_faire est en ajout seul'; END \$\$");
        $this->addSql('CREATE TRIGGER reste_a_faire_ajout_seul BEFORE UPDATE OR DELETE ON reste_a_faire FOR EACH ROW EXECUTE FUNCTION reste_a_faire_ajout_seul()');

        $this->addSql('CREATE TABLE fait_quotidien_projet (projet_id UUID NOT NULL, jour DATE NOT NULL, consomme_jours NUMERIC(10, 2) NOT NULL, raf_jours NUMERIC(10, 2) DEFAULT NULL, statut_calcule VARCHAR(20) NOT NULL, PRIMARY KEY (projet_id, jour))');
        $this->addSql('CREATE INDEX fait_quotidien_projet_jour_idx ON fait_quotidien_projet (jour)');
        $this->addSql('ALTER TABLE fait_quotidien_projet ADD CONSTRAINT fait_quotidien_projet_projet_fk FOREIGN KEY (projet_id) REFERENCES projet (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE fait_quotidien_projet');
        $this->addSql('DROP TABLE reste_a_faire');
        $this->addSql('DROP FUNCTION reste_a_faire_ajout_seul()');
        $this->addSql('ALTER TABLE projet DROP budget_jours_revise');
    }
}
