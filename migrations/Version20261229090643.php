<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261229090643 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'US-022 : préférence « graphiques sombres » par utilisateur (preference_utilisateur.theme_graphiques, clair par défaut).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("ALTER TABLE preference_utilisateur ADD theme_graphiques VARCHAR(10) DEFAULT 'clair' NOT NULL");
        $this->addSql("ALTER TABLE preference_utilisateur ADD CONSTRAINT preference_utilisateur_theme_graphiques_chk CHECK (theme_graphiques IN ('clair', 'sombre'))");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE preference_utilisateur DROP CONSTRAINT preference_utilisateur_theme_graphiques_chk');
        $this->addSql('ALTER TABLE preference_utilisateur DROP theme_graphiques');
    }
}
