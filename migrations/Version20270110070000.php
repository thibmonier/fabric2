<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20270110070000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'US-069 : tolérance des écarts entre sources (0,5 jour par personne, projet et semaine) dans la table seuil, modifiable sans redéploiement.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("INSERT INTO seuil (regle, niveau, valeur, unite, valide_depuis) VALUES ('ecart_sources', 'cible', 0.5, 'jours', '2026-01-01')");
    }

    public function down(Schema $schema): void
    {
        $this->addSql("DELETE FROM seuil WHERE regle = 'ecart_sources'");
    }
}
