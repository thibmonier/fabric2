<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261228171500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'US-004 : l\'import garde l\'emplacement du fichier tant qu\'il reste des anomalies à corriger (rejeu).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE import ADD emplacement VARCHAR(255) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE import DROP emplacement');
    }
}
