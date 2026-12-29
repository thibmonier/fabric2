<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261229120100 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'US-010 : affectations par semaine (ferme ou provisoire) et absences en jours, sans motif (tables lues et écrites en DBAL).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE affectation (id UUID NOT NULL, collaborateur_id UUID NOT NULL, projet_id UUID NOT NULL, semaine DATE NOT NULL, jours NUMERIC(5, 2) NOT NULL, nature VARCHAR(10) NOT NULL, source_id UUID NOT NULL, cle_source VARCHAR(100) NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX affectation_source_cle_uniq ON affectation (source_id, cle_source)');
        $this->addSql('CREATE INDEX affectation_projet_semaine_idx ON affectation (projet_id, semaine)');
        $this->addSql('ALTER TABLE affectation ADD CONSTRAINT affectation_collaborateur_fk FOREIGN KEY (collaborateur_id) REFERENCES collaborateur (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE affectation ADD CONSTRAINT affectation_projet_fk FOREIGN KEY (projet_id) REFERENCES projet (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE affectation ADD CONSTRAINT affectation_source_fk FOREIGN KEY (source_id) REFERENCES source (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE affectation ADD CONSTRAINT affectation_jours_chk CHECK (jours >= 0)');
        $this->addSql("ALTER TABLE affectation ADD CONSTRAINT affectation_nature_chk CHECK (nature IN ('ferme', 'provisoire'))");
        // La semaine se désigne par son lundi (isodow = 1).
        $this->addSql('ALTER TABLE affectation ADD CONSTRAINT affectation_lundi_chk CHECK (EXTRACT(ISODOW FROM semaine) = 1)');

        // Aucune colonne de motif, par construction : une absence est un nombre de jours (confidentialité).
        $this->addSql('CREATE TABLE absence (id UUID NOT NULL, collaborateur_id UUID NOT NULL, semaine DATE NOT NULL, jours NUMERIC(5, 2) NOT NULL, source_id UUID NOT NULL, cle_source VARCHAR(100) NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX absence_source_cle_uniq ON absence (source_id, cle_source)');
        $this->addSql('CREATE INDEX absence_collaborateur_semaine_idx ON absence (collaborateur_id, semaine)');
        $this->addSql('ALTER TABLE absence ADD CONSTRAINT absence_collaborateur_fk FOREIGN KEY (collaborateur_id) REFERENCES collaborateur (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE absence ADD CONSTRAINT absence_source_fk FOREIGN KEY (source_id) REFERENCES source (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE absence ADD CONSTRAINT absence_jours_chk CHECK (jours >= 0)');
        $this->addSql('ALTER TABLE absence ADD CONSTRAINT absence_lundi_chk CHECK (EXTRACT(ISODOW FROM semaine) = 1)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE absence');
        $this->addSql('DROP TABLE affectation');
    }
}
