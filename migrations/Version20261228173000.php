<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261228173000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'US-005 : empreinte du lot (UNIQUE source + empreinte), statut « deja_applique », un seul import en cours par source.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE import ALTER statut TYPE VARCHAR(20)');
        $this->addSql('ALTER TABLE import ADD empreinte VARCHAR(64) DEFAULT NULL');
        $this->addSql('CREATE UNIQUE INDEX import_source_empreinte_uniq ON import (source_id, empreinte)');
        // Filet de sécurité de la règle « 409 si un import est en cours pour la source » (course entre deux dépôts).
        $this->addSql("CREATE UNIQUE INDEX import_un_seul_en_cours_idx ON import (source_id) WHERE statut IN ('recu', 'valide')");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX import_un_seul_en_cours_idx');
        $this->addSql('DROP INDEX import_source_empreinte_uniq');
        $this->addSql('ALTER TABLE import DROP empreinte');
        $this->addSql("UPDATE import SET statut = 'applique' WHERE statut = 'deja_applique'");
        $this->addSql('ALTER TABLE import ALTER statut TYPE VARCHAR(10)');
    }
}
