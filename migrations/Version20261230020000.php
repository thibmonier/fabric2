<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261230020000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'US-016 : alerte généralisée (sans échéance, avec valeur et seuil), seuils historisés, fait_quotidien_projet.sante_calculee (ADR-008).';
    }

    public function up(Schema $schema): void
    {
        // Alerte : l'échéance devient facultative (règles de projet) ; valeur, seuil franchi et phrase d'explication sans donnée personnelle.
        $this->addSql('ALTER TABLE alerte ALTER COLUMN echeance_id DROP NOT NULL');
        $this->addSql('ALTER TABLE alerte ADD valeur NUMERIC(12, 2) DEFAULT NULL, ADD seuil NUMERIC(12, 2) DEFAULT NULL, ADD unite VARCHAR(10) DEFAULT NULL, ADD detail VARCHAR(250) DEFAULT NULL');
        $this->addSql('CREATE UNIQUE INDEX alerte_projet_regle_ouverte_uniq ON alerte (projet_id, regle) WHERE echeance_id IS NULL AND close_le IS NULL');
        $this->addSql('CREATE INDEX alerte_ouvertes_idx ON alerte (projet_id, niveau, ouverte_le) WHERE close_le IS NULL');

        // Seuils historisés : la valeur en vigueur est la plus récente déjà valide ; les seuils d'échéance en jours sont repris.
        $this->addSql('ALTER TABLE seuil ADD valeur NUMERIC(10, 2) DEFAULT NULL, ADD unite VARCHAR(10) DEFAULT NULL');
        $this->addSql("ALTER TABLE seuil ADD valide_depuis TIMESTAMP(0) WITH TIME ZONE NOT NULL DEFAULT '2026-01-01 00:00:00+00'");
        $this->addSql("UPDATE seuil SET valeur = jours, unite = 'jours'");
        $this->addSql('ALTER TABLE seuil ALTER COLUMN valeur SET NOT NULL, ALTER COLUMN unite SET NOT NULL');
        $this->addSql('ALTER TABLE seuil DROP CONSTRAINT seuil_pkey');
        $this->addSql('ALTER TABLE seuil ADD PRIMARY KEY (regle, niveau, valide_depuis)');
        $this->addSql('ALTER TABLE seuil DROP COLUMN jours');
        $this->addSql('ALTER TABLE seuil ALTER COLUMN valide_depuis DROP DEFAULT');
        $this->addSql('ALTER TABLE seuil ADD CONSTRAINT seuil_valeur_chk CHECK (valeur > 0)');
        $this->addSql("INSERT INTO seuil (regle, niveau, valeur, unite, valide_depuis) VALUES
            ('derive_budget', 'orange', 5, 'pct', '2026-01-01'), ('derive_budget', 'rouge', 10, 'pct', '2026-01-01'),
            ('point_hebdo_manquant', 'orange', 3, 'jours', '2026-01-01'),
            ('reste_a_faire_ancien', 'orange', 14, 'jours', '2026-01-01'), ('reste_a_faire_ancien', 'rouge', 28, 'jours', '2026-01-01'),
            ('intercontrat', 'orange', 10, 'pct', '2026-01-01'), ('intercontrat', 'rouge', 15, 'pct', '2026-01-01')");

        // statut_calcule porte la complétude du fait (ADR-003) : la santé a sa propre colonne, nulle tant qu'aucun recalcul n'a eu lieu.
        $this->addSql('ALTER TABLE fait_quotidien_projet ADD sante_calculee VARCHAR(10) DEFAULT NULL');
        $this->addSql("ALTER TABLE fait_quotidien_projet ADD CONSTRAINT fait_quotidien_projet_sante_chk CHECK (sante_calculee IN ('vert', 'orange', 'rouge'))");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE fait_quotidien_projet DROP CONSTRAINT fait_quotidien_projet_sante_chk');
        $this->addSql('ALTER TABLE fait_quotidien_projet DROP COLUMN sante_calculee');

        $this->addSql("DELETE FROM seuil WHERE regle <> 'echeance_non_facturee'");
        // Seule la version la plus récente de chaque seuil d'échéance est conservée.
        $this->addSql('DELETE FROM seuil s USING seuil r WHERE s.regle = r.regle AND s.niveau = r.niveau AND s.valide_depuis < r.valide_depuis');
        $this->addSql('ALTER TABLE seuil DROP CONSTRAINT seuil_valeur_chk');
        $this->addSql('ALTER TABLE seuil ADD jours SMALLINT DEFAULT NULL');
        $this->addSql('UPDATE seuil SET jours = valeur');
        $this->addSql('ALTER TABLE seuil ALTER COLUMN jours SET NOT NULL');
        $this->addSql('ALTER TABLE seuil DROP CONSTRAINT seuil_pkey');
        $this->addSql('ALTER TABLE seuil ADD PRIMARY KEY (regle, niveau)');
        $this->addSql('ALTER TABLE seuil DROP COLUMN valide_depuis, DROP COLUMN unite, DROP COLUMN valeur');
        $this->addSql('ALTER TABLE seuil ADD CONSTRAINT seuil_jours_chk CHECK (jours > 0)');

        $this->addSql('DROP INDEX alerte_ouvertes_idx');
        $this->addSql('DROP INDEX alerte_projet_regle_ouverte_uniq');
        $this->addSql('DELETE FROM alerte WHERE echeance_id IS NULL');
        $this->addSql('ALTER TABLE alerte DROP COLUMN detail, DROP COLUMN unite, DROP COLUMN seuil, DROP COLUMN valeur');
        $this->addSql('ALTER TABLE alerte ALTER COLUMN echeance_id SET NOT NULL');
    }
}
