<?php

declare(strict_types=1);

// Story: US-025

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/** Le plafond d'appels IA se réserve avant l'appel : le journal accepte l'état « en_cours » (Sécurité 4, audit sprint 6). */
final class Version20261231050000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'appel_ia : résultat « en_cours » pour la réservation atomique du plafond';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE appel_ia DROP CONSTRAINT appel_ia_resultat_chk');
        $this->addSql("ALTER TABLE appel_ia ADD CONSTRAINT appel_ia_resultat_chk CHECK (resultat IN ('en_cours', 'ok', 'echec'))");
    }

    public function down(Schema $schema): void
    {
        // Une réservation jamais terminée (processus interrompu) a été comptée puis perdue : elle redevient un échec.
        $this->addSql("UPDATE appel_ia SET resultat = 'echec' WHERE resultat = 'en_cours'");
        $this->addSql('ALTER TABLE appel_ia DROP CONSTRAINT appel_ia_resultat_chk');
        $this->addSql("ALTER TABLE appel_ia ADD CONSTRAINT appel_ia_resultat_chk CHECK (resultat IN ('ok', 'echec'))");
    }
}
