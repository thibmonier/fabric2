<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20270105040100 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'US-053 : plafond de besoins par projet (20) dans la table seuil, modifiable sans redéploiement.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("INSERT INTO seuil (regle, niveau, valeur, unite, valide_depuis) VALUES ('besoins_par_projet', 'cible', 20, 'besoins', '2026-01-01')");
    }

    public function down(Schema $schema): void
    {
        $this->addSql("DELETE FROM seuil WHERE regle = 'besoins_par_projet'");
    }
}
