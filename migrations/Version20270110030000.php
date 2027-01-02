<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20270110030000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'US-067 : source « Float (export CSV) » (float-people) et date des données de l\'import (fraîcheur lue dans le préambule de l\'export), ADR-015.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE import ADD donnees_au TIMESTAMP(0) WITH TIME ZONE DEFAULT NULL');
        // Colonne `id` de type guid sans valeur par défaut : l'identifiant est tiré ici, une seule fois (idempotent grâce au code unique).
        $this->addSql("INSERT INTO source (id, code, libelle) VALUES (gen_random_uuid(), 'float-people', 'Float (export CSV)') ON CONFLICT (code) DO NOTHING");
    }

    public function down(Schema $schema): void
    {
        // Une source déjà utilisée par des imports ne se supprime pas (clés étrangères) : le retour arrière échoue alors, volontairement.
        $this->addSql("DELETE FROM source WHERE code = 'float-people'");
        $this->addSql('ALTER TABLE import DROP donnees_au');
    }
}
