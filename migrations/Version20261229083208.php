<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261229083208 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'US-011 : point hebdomadaire d\'un projet (un seul par projet et par semaine), avec les chiffres importés figés.';
    }

    public function up(Schema $schema): void
    {
        // Table lue et écrite en DBAL, exclue du schema_filter comme cout_profil.
        $this->addSql('CREATE TABLE point_hebdo (id UUID NOT NULL, projet_id UUID NOT NULL, semaine DATE NOT NULL, synthese VARCHAR(2000) DEFAULT NULL, consomme_jours NUMERIC(8, 2) DEFAULT NULL, reste_a_faire_jours NUMERIC(8, 2) DEFAULT NULL, atterrissage_jours NUMERIC(8, 2) DEFAULT NULL, saisi_par VARCHAR(100) NOT NULL, saisi_le TIMESTAMP(0) WITH TIME ZONE NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX point_hebdo_projet_semaine_uniq ON point_hebdo (projet_id, semaine)');
        $this->addSql('ALTER TABLE point_hebdo ADD CONSTRAINT point_hebdo_projet_fk FOREIGN KEY (projet_id) REFERENCES projet (id) ON DELETE RESTRICT');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE point_hebdo');
    }
}
