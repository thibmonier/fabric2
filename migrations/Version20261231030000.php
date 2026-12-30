<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261231030000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'US-024 : source « API Float » (float_api), importée chaque jour en lecture seule (ADR-010).';
    }

    public function up(Schema $schema): void
    {
        // Colonne `id` de type guid sans valeur par défaut : l'identifiant est tiré ici, une seule fois (idempotent grâce au code unique).
        $this->addSql("INSERT INTO source (id, code, libelle) VALUES (gen_random_uuid(), 'float_api', 'API Float') ON CONFLICT (code) DO NOTHING");
    }

    public function down(Schema $schema): void
    {
        // Une source déjà utilisée par des imports ne se supprime pas (clés étrangères) : le retour arrière échoue alors, volontairement.
        $this->addSql("DELETE FROM source WHERE code = 'float_api'");
    }
}
