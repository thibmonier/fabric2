<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20270104020100 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'US-047 : table besoin (profil, jours par semaine, période, certitude) déclaré par le chef de projet (FR-043, ADR-012).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE besoin (id UUID NOT NULL, projet_id UUID NOT NULL, profil_code VARCHAR(200) NOT NULL, jours_par_semaine NUMERIC(3, 1) NOT NULL, du DATE NOT NULL, au DATE NOT NULL, certitude VARCHAR(10) NOT NULL, declare_par VARCHAR(40) NOT NULL, declare_le TIMESTAMP(0) WITH TIME ZONE NOT NULL, PRIMARY KEY (id))');
        $this->addSql('ALTER TABLE besoin ADD CONSTRAINT besoin_projet_fk FOREIGN KEY (projet_id) REFERENCES projet (id) ON DELETE RESTRICT');
        // De 0,5 à 5 jours par semaine, par pas de 0,5 (décision du PO) ; la semaine d'un besoin se déduit de ses dates.
        $this->addSql('ALTER TABLE besoin ADD CONSTRAINT besoin_jours_chk CHECK (jours_par_semaine >= 0.5 AND jours_par_semaine <= 5 AND jours_par_semaine * 2 = TRUNC(jours_par_semaine * 2))');
        $this->addSql('ALTER TABLE besoin ADD CONSTRAINT besoin_periode_chk CHECK (au >= du)');
        $this->addSql("ALTER TABLE besoin ADD CONSTRAINT besoin_certitude_chk CHECK (certitude IN ('ferme', 'probable'))");
        $this->addSql("ALTER TABLE besoin ADD CONSTRAINT besoin_profil_chk CHECK (profil_code <> '')");
        $this->addSql('CREATE INDEX besoin_projet_idx ON besoin (projet_id)');
        $this->addSql('CREATE INDEX besoin_periode_idx ON besoin (du, au)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE besoin');
    }
}
