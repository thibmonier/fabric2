<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261228165806 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'US-004 : correspondance (UNIQUE source_id + type_objet + cle_source).';
    }

    // Les FK et index de US-002 que `migrations:diff` proposerait de supprimer sont voulus : on ne les touche pas.
    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE correspondance (type_objet VARCHAR(20) NOT NULL, cle_source VARCHAR(100) NOT NULL, id_interne UUID NOT NULL, cree_par VARCHAR(100) NOT NULL, cree_le TIMESTAMP(0) WITH TIME ZONE NOT NULL, id UUID NOT NULL, source_id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX correspondance_source_type_cle_uniq ON correspondance (source_id, type_objet, cle_source)');
        $this->addSql('CREATE INDEX IDX_A562D1E7953C1C61 ON correspondance (source_id)');
        $this->addSql('ALTER TABLE correspondance ADD CONSTRAINT FK_A562D1E7953C1C61 FOREIGN KEY (source_id) REFERENCES source (id) ON DELETE RESTRICT');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE correspondance');
    }
}
