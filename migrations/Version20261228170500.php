<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261228170500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'US-004 : l\'anomalie retient le type et la clé source qu\'il faut relier (identifiant_inconnu).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE anomalie ADD type_objet_reference VARCHAR(20) DEFAULT NULL');
        $this->addSql('ALTER TABLE anomalie ADD cle_reference VARCHAR(100) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE anomalie DROP type_objet_reference');
        $this->addSql('ALTER TABLE anomalie DROP cle_reference');
    }
}
