<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20270110080000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'US-067 : un import en cours par source et par type d\'objet (un export Float lance les affectations puis les absences).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('DROP INDEX import_un_seul_en_cours_idx');
        $this->addSql("CREATE UNIQUE INDEX import_un_en_cours_par_type_idx ON import (source_id, type_objet) WHERE statut IN ('recu', 'valide')");
    }

    public function down(Schema $schema): void
    {
        // Le retour échoue s'il reste deux imports en cours d'une même source : attendre la fin de leur traitement.
        $this->addSql('DROP INDEX import_un_en_cours_par_type_idx');
        $this->addSql("CREATE UNIQUE INDEX import_un_seul_en_cours_idx ON import (source_id) WHERE statut IN ('recu', 'valide')");
    }
}
