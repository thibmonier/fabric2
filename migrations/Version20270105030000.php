<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20270105030000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'US-056 : table controle_alertes, un contrôle périodique de tous les projets (ADR-013).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE controle_alertes (id UUID NOT NULL, demarre_le TIMESTAMP(0) WITH TIME ZONE NOT NULL, termine_le TIMESTAMP(0) WITH TIME ZONE NOT NULL, projets_evalues INT NOT NULL, echecs INT NOT NULL, resultat VARCHAR(10) NOT NULL, PRIMARY KEY (id))');
        $this->addSql("ALTER TABLE controle_alertes ADD CONSTRAINT controle_alertes_resultat_chk CHECK (resultat IN ('reussi', 'partiel', 'echec'))");
        $this->addSql('ALTER TABLE controle_alertes ADD CONSTRAINT controle_alertes_compteurs_chk CHECK (projets_evalues >= 0 AND echecs >= 0)');
        $this->addSql('ALTER TABLE controle_alertes ADD CONSTRAINT controle_alertes_periode_chk CHECK (termine_le >= demarre_le)');
        $this->addSql('CREATE INDEX controle_alertes_termine_idx ON controle_alertes (termine_le DESC)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE controle_alertes');
    }
}
