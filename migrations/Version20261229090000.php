<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261229090000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'US-008 : coût prévu et achats du projet, profil du collaborateur et coût journalier par profil (jamais par personne).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE projet ADD cout_prevu NUMERIC(14, 2) DEFAULT NULL');
        $this->addSql('ALTER TABLE projet ADD achats NUMERIC(14, 2) DEFAULT NULL');
        $this->addSql('ALTER TABLE collaborateur ADD profil_code VARCHAR(200) DEFAULT NULL');

        // Table lue et écrite en DBAL, exclue du schema_filter comme fait_quotidien_projet.
        $this->addSql('CREATE TABLE cout_profil (id UUID NOT NULL, profil_code VARCHAR(200) NOT NULL, cout_journalier NUMERIC(14, 2) NOT NULL, valable_du DATE NOT NULL, source_id UUID NOT NULL, cle_source VARCHAR(100) NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX cout_profil_source_cle_uniq ON cout_profil (source_id, cle_source)');
        $this->addSql('CREATE UNIQUE INDEX cout_profil_profil_date_uniq ON cout_profil (profil_code, valable_du)');
        $this->addSql('ALTER TABLE cout_profil ADD CONSTRAINT cout_profil_source_fk FOREIGN KEY (source_id) REFERENCES source (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE cout_profil ADD CONSTRAINT cout_profil_cout_chk CHECK (cout_journalier >= 0)');
        $this->addSql('ALTER TABLE projet ADD CONSTRAINT projet_couts_chk CHECK (cout_prevu >= 0 AND achats >= 0)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE cout_profil');
        $this->addSql('ALTER TABLE projet DROP CONSTRAINT projet_couts_chk');
        $this->addSql('ALTER TABLE collaborateur DROP profil_code');
        $this->addSql('ALTER TABLE projet DROP achats');
        $this->addSql('ALTER TABLE projet DROP cout_prevu');
    }
}
