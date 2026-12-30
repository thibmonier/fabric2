<?php

declare(strict_types=1);

// Story: US-019

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/** Index de l'activité par personne et par semaine : sans lui, chaque sous-requête de DbalActiviteLecture parcourt toute la table affectation. */
final class Version20261230040100 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Index affectation (collaborateur_id, semaine) pour l\'activité des 4 semaines (US-019)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE INDEX affectation_collaborateur_semaine_idx ON affectation (collaborateur_id, semaine)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX affectation_collaborateur_semaine_idx');
    }
}
