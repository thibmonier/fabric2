<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20270105020000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'US-060 : table risque (au plus trois risques ouverts par projet, une action, un responsable, une échéance) (FR-045).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE risque (id UUID NOT NULL, projet_id UUID NOT NULL, libelle VARCHAR(200) NOT NULL, gravite VARCHAR(10) NOT NULL, action VARCHAR(500) NOT NULL, responsable VARCHAR(100) NOT NULL, echeance DATE NOT NULL, statut VARCHAR(10) NOT NULL, cree_par VARCHAR(40) NOT NULL, cree_le TIMESTAMP(0) WITH TIME ZONE NOT NULL, clos_le TIMESTAMP(0) WITH TIME ZONE DEFAULT NULL, PRIMARY KEY (id))');
        $this->addSql('ALTER TABLE risque ADD CONSTRAINT risque_projet_fk FOREIGN KEY (projet_id) REFERENCES projet (id) ON DELETE RESTRICT');
        $this->addSql("ALTER TABLE risque ADD CONSTRAINT risque_gravite_chk CHECK (gravite IN ('faible', 'moyenne', 'elevee'))");
        $this->addSql("ALTER TABLE risque ADD CONSTRAINT risque_statut_chk CHECK (statut IN ('ouvert', 'clos'))");
        $this->addSql("ALTER TABLE risque ADD CONSTRAINT risque_champs_chk CHECK (libelle <> '' AND action <> '' AND responsable <> '')");
        // Un risque clos porte sa date de clôture, un risque ouvert n'en porte pas.
        $this->addSql("ALTER TABLE risque ADD CONSTRAINT risque_cloture_chk CHECK ((statut = 'clos') = (clos_le IS NOT NULL))");
        $this->addSql('CREATE INDEX risque_projet_statut_idx ON risque (projet_id, statut)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE risque');
    }
}
