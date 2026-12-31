<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20270104020000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'US-046 : seuils d\'occupation du staffing (sous-chargé sous 80 %, surcharge au-dessus de 100 %) dans la table seuil historisée (ADR-012).';
    }

    public function up(Schema $schema): void
    {
        // Seuils de la maquette dashboard-staffing, non validés par la finance : une nouvelle ligne datée les remplace sans déploiement.
        $this->addSql("INSERT INTO seuil (regle, niveau, valeur, unite, valide_depuis) VALUES
            ('occupation_sous_charge', 'cible', 80, 'pct', '2026-01-01'),
            ('occupation_surcharge', 'cible', 100, 'pct', '2026-01-01')");
    }

    public function down(Schema $schema): void
    {
        $this->addSql("DELETE FROM seuil WHERE regle IN ('occupation_sous_charge', 'occupation_surcharge')");
    }
}
