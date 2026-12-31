<?php

declare(strict_types=1);

// Story: US-020

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/** Les chiffres de la BU filtrent ces colonnes seules, sans collaborateur ni projet : les index composites existants ne servent pas (audit technique sprint 6, point 3). */
final class Version20261231050100 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Index sur temps(jour), absence(semaine), affectation(semaine) et echeance(date_facturation) pour les chiffres de la BU';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE INDEX temps_jour_idx ON temps (jour)');
        $this->addSql('CREATE INDEX absence_semaine_idx ON absence (semaine)');
        $this->addSql('CREATE INDEX affectation_semaine_idx ON affectation (semaine)');
        $this->addSql('CREATE INDEX echeance_date_facturation_idx ON echeance (date_facturation)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX echeance_date_facturation_idx');
        $this->addSql('DROP INDEX affectation_semaine_idx');
        $this->addSql('DROP INDEX absence_semaine_idx');
        $this->addSql('DROP INDEX temps_jour_idx');
    }
}
