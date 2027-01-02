<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Projet\Infrastructure\Doctrine\DbalSeuilsRepository;
use App\Tests\Support\Integration\HorlogeFixe;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Psr\Log\NullLogger;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-053 CA-2 : le plafond de besoins par projet est une borne de la table `seuil`, modifiable sans redéploiement.
final class PlafondBesoinsSeuilTest extends KernelTestCase
{
    use ResetDatabase;

    private const string MIGRATION = 'DoctrineMigrations\Version20270105040100';

    public function testLaMigrationSemeUnPlafondDeVingtBesoins(): void
    {
        self::assertSame(20, $this->depot()->plafondBesoins());
    }

    public function testLePlafondSeModifieEnBaseSansRedeploiement(): void
    {
        $this->connexion()->executeStatement("UPDATE seuil SET valeur = 35 WHERE regle = 'besoins_par_projet'");

        self::assertSame(35, $this->depot()->plafondBesoins());
    }

    public function testSansLigneLePlafondRevientAVingt(): void
    {
        $this->connexion()->executeStatement("DELETE FROM seuil WHERE regle = 'besoins_par_projet'");

        self::assertSame(20, $this->depot()->plafondBesoins());
    }

    public function testLaMigrationEstReversible(): void
    {
        /** @var class-string<AbstractMigration> $classe */
        $classe = self::MIGRATION;
        $migration = new $classe($this->connexion(), new NullLogger());
        $migration->down(new Schema());
        foreach ($migration->getSql() as $requete) {
            $this->connexion()->executeStatement($requete->getStatement());
        }

        self::assertSame(0, $this->connexion()->fetchOne("SELECT COUNT(*) FROM seuil WHERE regle = 'besoins_par_projet'"));
    }

    private function depot(): DbalSeuilsRepository
    {
        return new DbalSeuilsRepository($this->connexion(), new HorlogeFixe(new \DateTimeImmutable('2026-12-28T10:00:00+01:00')));
    }

    private function connexion(): Connection
    {
        return self::getContainer()->get(Connection::class);
    }
}
