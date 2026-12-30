<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261231030100 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'US-023 : seuil d\'ancienneté d\'une source (2 jours, décision du PO), modifiable sans redéploiement.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("INSERT INTO seuil (regle, niveau, valeur, unite, valide_depuis) VALUES ('source_ancienne', 'orange', 2, 'jours', '2026-01-01')");
    }

    public function down(Schema $schema): void
    {
        $this->addSql("DELETE FROM seuil WHERE regle = 'source_ancienne'");
    }
}
