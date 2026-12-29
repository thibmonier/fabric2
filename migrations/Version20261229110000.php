<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261229110000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'US-015 : demandes d\'arbitrage des chefs de projet au directeur (cause, options, échéance, réponse), invariants en CHECK.';
    }

    public function up(Schema $schema): void
    {
        // Table lue et écrite en DBAL (options en jsonb), exclue du schema_filter comme note.
        $this->addSql('CREATE TABLE arbitrage (id UUID NOT NULL, projet_id UUID NOT NULL, cause TEXT NOT NULL, options JSONB NOT NULL, echeance DATE NOT NULL, statut VARCHAR(20) NOT NULL, demande_par VARCHAR(100) NOT NULL, demande_le TIMESTAMP(0) WITH TIME ZONE NOT NULL, option_retenue SMALLINT DEFAULT NULL, reponse TEXT DEFAULT NULL, repondu_par VARCHAR(100) DEFAULT NULL, repondu_le TIMESTAMP(0) WITH TIME ZONE DEFAULT NULL, PRIMARY KEY (id))');
        $this->addSql('ALTER TABLE arbitrage ADD CONSTRAINT arbitrage_projet_fk FOREIGN KEY (projet_id) REFERENCES projet (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE arbitrage ADD CONSTRAINT arbitrage_cause_chk CHECK (length(btrim(cause)) > 0)');
        $this->addSql('ALTER TABLE arbitrage ADD CONSTRAINT arbitrage_options_chk CHECK (CASE WHEN jsonb_typeof(options) = \'array\' THEN jsonb_array_length(options) >= 2 ELSE false END)');
        $this->addSql('ALTER TABLE arbitrage ADD CONSTRAINT arbitrage_statut_chk CHECK (statut IN (\'ouverte\', \'tranchee\', \'retiree\'))');
        $this->addSql('ALTER TABLE arbitrage ADD CONSTRAINT arbitrage_reponse_chk CHECK (CASE WHEN statut = \'tranchee\' THEN option_retenue BETWEEN 1 AND jsonb_array_length(options) AND repondu_par IS NOT NULL AND repondu_le IS NOT NULL ELSE option_retenue IS NULL AND reponse IS NULL AND repondu_par IS NULL AND repondu_le IS NULL END)');
        $this->addSql('CREATE INDEX arbitrage_projet_idx ON arbitrage (projet_id)');
        $this->addSql('CREATE INDEX arbitrage_statut_echeance_idx ON arbitrage (statut, echeance)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE arbitrage');
    }
}
