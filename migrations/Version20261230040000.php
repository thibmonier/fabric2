<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261230040000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'US-019 : seuils d\'intercontrat hebdomadaire en pourcentage (CDC § 10 : orange à 10 %, rouge à 15 %), modifiables sans redéploiement.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE seuil_intercontrat (niveau VARCHAR(10) NOT NULL, pourcentage NUMERIC(5, 2) NOT NULL, PRIMARY KEY (niveau))');
        $this->addSql("ALTER TABLE seuil_intercontrat ADD CONSTRAINT seuil_intercontrat_niveau_chk CHECK (niveau IN ('orange', 'rouge'))");
        $this->addSql('ALTER TABLE seuil_intercontrat ADD CONSTRAINT seuil_intercontrat_pourcentage_chk CHECK (pourcentage > 0 AND pourcentage <= 100)');
        // Seuils du CDC § 10, non validés par la finance : en base pour être ajustés sans déploiement.
        $this->addSql("INSERT INTO seuil_intercontrat (niveau, pourcentage) VALUES ('orange', 10), ('rouge', 15)");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE seuil_intercontrat');
    }
}
