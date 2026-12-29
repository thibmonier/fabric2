<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261229083824 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'US-012 : statut global justifié du point hebdomadaire et cotation par axe (une par axe et par point).';
    }

    public function up(Schema $schema): void
    {
        // Le DEFAULT temporaire ne sert qu'aux lignes déjà présentes (aucune en production avant US-012) : il est retiré aussitôt.
        $this->addSql('ALTER TABLE point_hebdo ADD statut_global VARCHAR(10) NOT NULL DEFAULT \'vert\'');
        $this->addSql('ALTER TABLE point_hebdo ADD statut_affiche VARCHAR(10) NOT NULL DEFAULT \'vert\'');
        $this->addSql('ALTER TABLE point_hebdo ALTER statut_global DROP DEFAULT');
        $this->addSql('ALTER TABLE point_hebdo ALTER statut_affiche DROP DEFAULT');
        $this->addSql('ALTER TABLE point_hebdo ADD justification VARCHAR(2000) DEFAULT NULL');
        $this->addSql('ALTER TABLE point_hebdo ADD CONSTRAINT point_hebdo_statuts_chk CHECK (statut_global IN (\'vert\', \'orange\', \'rouge\') AND statut_affiche IN (\'vert\', \'orange\', \'rouge\'))');

        $this->addSql('CREATE TABLE cotation (id UUID NOT NULL, point_hebdo_id UUID NOT NULL, axe VARCHAR(20) NOT NULL, niveau VARCHAR(10) NOT NULL, tendance VARCHAR(10) NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX cotation_point_axe_uniq ON cotation (point_hebdo_id, axe)');
        $this->addSql('ALTER TABLE cotation ADD CONSTRAINT cotation_point_fk FOREIGN KEY (point_hebdo_id) REFERENCES point_hebdo (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE cotation ADD CONSTRAINT cotation_valeurs_chk CHECK (axe IN (\'delais\', \'perimetre_qualite\', \'budget\', \'relation_client\') AND niveau IN (\'vert\', \'orange\', \'rouge\') AND tendance IN (\'hausse\', \'stable\', \'baisse\'))');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE cotation');
        $this->addSql('ALTER TABLE point_hebdo DROP CONSTRAINT point_hebdo_statuts_chk');
        $this->addSql('ALTER TABLE point_hebdo DROP justification');
        $this->addSql('ALTER TABLE point_hebdo DROP statut_affiche');
        $this->addSql('ALTER TABLE point_hebdo DROP statut_global');
    }
}
