<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261229084356 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'US-013 : jalon d\'un projet (date prévue, date précédente) et suivi du jalon dans le point hebdomadaire (confiance de 1 à 5, dérive de date).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE jalon (id UUID NOT NULL, projet_id UUID NOT NULL, libelle VARCHAR(200) NOT NULL, date_prevue DATE NOT NULL, date_precedente DATE DEFAULT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX jalon_projet_date_idx ON jalon (projet_id, date_prevue)');
        $this->addSql('ALTER TABLE jalon ADD CONSTRAINT jalon_projet_fk FOREIGN KEY (projet_id) REFERENCES projet (id) ON DELETE RESTRICT');

        $this->addSql('ALTER TABLE point_hebdo ADD jalon_id UUID DEFAULT NULL');
        $this->addSql('ALTER TABLE point_hebdo ADD jalon_date DATE DEFAULT NULL');
        $this->addSql('ALTER TABLE point_hebdo ADD confiance_jalon SMALLINT DEFAULT NULL');
        $this->addSql('ALTER TABLE point_hebdo ADD derive_jalon_jours INT DEFAULT NULL');
        $this->addSql('ALTER TABLE point_hebdo ADD CONSTRAINT point_hebdo_jalon_fk FOREIGN KEY (jalon_id) REFERENCES jalon (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE point_hebdo ADD CONSTRAINT point_hebdo_confiance_chk CHECK (confiance_jalon BETWEEN 1 AND 5)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE point_hebdo DROP CONSTRAINT point_hebdo_confiance_chk');
        $this->addSql('ALTER TABLE point_hebdo DROP CONSTRAINT point_hebdo_jalon_fk');
        $this->addSql('ALTER TABLE point_hebdo DROP derive_jalon_jours');
        $this->addSql('ALTER TABLE point_hebdo DROP confiance_jalon');
        $this->addSql('ALTER TABLE point_hebdo DROP jalon_date');
        $this->addSql('ALTER TABLE point_hebdo DROP jalon_id');
        $this->addSql('DROP TABLE jalon');
    }
}
