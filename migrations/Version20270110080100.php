<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20270110080100 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'US-068 : seuil d\'indisponibilité d\'une source (48 heures ouvrées sans import appliqué, réponse par défaut du PO), modifiable sans redéploiement.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("INSERT INTO seuil (regle, niveau, valeur, unite, valide_depuis) VALUES ('source_indisponible', 'orange', 48, 'h_ouvrees', '2026-01-01')");
    }

    public function down(Schema $schema): void
    {
        $this->addSql("DELETE FROM seuil WHERE regle = 'source_indisponible'");
    }
}
