<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261228180000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'US-021 : préférence de thème par utilisateur (preference_utilisateur).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE preference_utilisateur (utilisateur_code VARCHAR(40) NOT NULL, theme VARCHAR(10) NOT NULL, PRIMARY KEY (utilisateur_code))');
        $this->addSql("ALTER TABLE preference_utilisateur ADD CONSTRAINT preference_utilisateur_theme_chk CHECK (theme IN ('clair', 'sombre'))");
        $this->addSql('ALTER TABLE preference_utilisateur ADD CONSTRAINT preference_utilisateur_utilisateur_fk FOREIGN KEY (utilisateur_code) REFERENCES utilisateur (code) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE preference_utilisateur');
    }
}
