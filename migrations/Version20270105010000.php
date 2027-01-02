<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20270105010000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'US-054 : accusé de réception et report d\'une alerte (accusee_par, accusee_le, reportee_jusqu_au, niveau_au_report, report_leve_le ; ADR-013).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE alerte ADD accusee_par VARCHAR(40) DEFAULT NULL, ADD accusee_le TIMESTAMP(0) WITH TIME ZONE DEFAULT NULL, ADD reportee_jusqu_au DATE DEFAULT NULL, ADD niveau_au_report VARCHAR(10) DEFAULT NULL, ADD report_leve_le TIMESTAMP(0) WITH TIME ZONE DEFAULT NULL');
        $this->addSql('ALTER TABLE alerte ADD CONSTRAINT alerte_accuse_chk CHECK ((accusee_par IS NULL) = (accusee_le IS NULL))');
        // Le report et le niveau du jour du report vont ensemble ; le niveau a le même domaine que `niveau`.
        $this->addSql('ALTER TABLE alerte ADD CONSTRAINT alerte_report_chk CHECK ((reportee_jusqu_au IS NULL) = (niveau_au_report IS NULL))');
        $this->addSql("ALTER TABLE alerte ADD CONSTRAINT alerte_niveau_report_chk CHECK (niveau_au_report IN ('orange', 'rouge'))");
        $this->addSql('ALTER TABLE alerte ADD CONSTRAINT alerte_report_leve_chk CHECK (report_leve_le IS NULL OR reportee_jusqu_au IS NOT NULL)');
        $this->addSql('CREATE INDEX alerte_reportees_idx ON alerte (reportee_jusqu_au) WHERE close_le IS NULL AND reportee_jusqu_au IS NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX alerte_reportees_idx');
        $this->addSql('ALTER TABLE alerte DROP CONSTRAINT alerte_report_leve_chk, DROP CONSTRAINT alerte_niveau_report_chk, DROP CONSTRAINT alerte_report_chk, DROP CONSTRAINT alerte_accuse_chk');
        $this->addSql('ALTER TABLE alerte DROP accusee_par, DROP accusee_le, DROP reportee_jusqu_au, DROP niveau_au_report, DROP report_leve_le');
    }
}
