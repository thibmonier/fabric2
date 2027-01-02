<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20270110020000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'US-063 : index du reste à faire par lot, profil et date de saisie (dernière saisie de chaque couple), aucune colonne nouvelle.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE INDEX reste_a_faire_lot_profil_saisi_idx ON reste_a_faire (lot_id, profil_code, saisi_le DESC)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX reste_a_faire_lot_profil_saisi_idx');
    }
}
