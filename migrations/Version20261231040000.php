<?php

declare(strict_types=1);

// Story: US-025

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/** Journal des appels au fournisseur d'IA : aucune colonne de texte libre, par construction (ni consigne ni réponse). */
final class Version20261231040000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Table appel_ia, journal sans contenu des synthèses demandées (US-025)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE appel_ia (id UUID NOT NULL, profil VARCHAR(40) NOT NULL, appele_le TIMESTAMP(0) WITH TIME ZONE NOT NULL, taille_entree INT NOT NULL, duree_ms INT NOT NULL, resultat VARCHAR(10) NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX appel_ia_profil_appele_le_idx ON appel_ia (profil, appele_le)');
        $this->addSql("ALTER TABLE appel_ia ADD CONSTRAINT appel_ia_resultat_chk CHECK (resultat IN ('ok', 'echec'))");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE appel_ia');
    }
}
