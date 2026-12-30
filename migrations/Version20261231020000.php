<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261231020000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'US-020 : cibles de la BU dans la table seuil historisée (TACE 85 %, CA produit 240 à 320 k€), modifiables sans redéploiement.';
    }

    public function up(Schema $schema): void
    {
        // Cibles de la maquette dashboard-finance, non validées par la finance (ADR-003, ADR-009) : une nouvelle ligne datée les remplace sans déploiement.
        $this->addSql("INSERT INTO seuil (regle, niveau, valeur, unite, valide_depuis) VALUES
            ('tace_cible', 'cible', 85, 'pct', '2026-01-01'),
            ('ca_produit_min', 'cible', 240000, 'eur', '2026-01-01'),
            ('ca_produit_max', 'cible', 320000, 'eur', '2026-01-01')");
    }

    public function down(Schema $schema): void
    {
        $this->addSql("DELETE FROM seuil WHERE regle IN ('tace_cible', 'ca_produit_min', 'ca_produit_max')");
    }
}
