<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261229120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'US-038 : nom du fichier déposé, affiché dans le suivi des imports.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE import ADD nom_fichier VARCHAR(255) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE import DROP nom_fichier');
    }
}
