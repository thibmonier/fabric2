<?php

declare(strict_types=1);

namespace App\Tests\Integration\Integration;

use App\Integration\Application\ImporterLot;
use App\Integration\Application\ImporterLotHandler;
use App\Integration\Domain\Import;
use App\Integration\Domain\ImportRepository;
use App\Integration\Domain\SourceRepository;
use App\Integration\Domain\StatutImport;
use App\Integration\Domain\TypeObjet;
use App\Integration\Infrastructure\Fixtures\CorrespondancesFloatFixtures;
use App\Integration\Infrastructure\Fixtures\JeuFictifFixtures;
use App\Integration\Infrastructure\Fixtures\SourcesFixtures;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-043 CA-1 et CA-2 : sur le jeu fictif de demo, l'import Float simulé n'a qu'une anomalie, volontaire (personne inconnue de Float).
final class ImportFloatDemoTest extends KernelTestCase
{
    use ResetDatabase;

    public function testL_importSimuleDuJeuDeDemoNeLaisseQueLAnomalieVolontaire(): void
    {
        $this->chargerLeJeu();

        $import = $this->lancerLImportFloat();

        self::assertSame(StatutImport::Applique, $import->statut);
        self::assertSame(['identifiant_inconnu'], $this->connexion()->fetchFirstColumn('SELECT type FROM anomalie'));
        self::assertGreaterThan(0, $this->connexion()->fetchOne("SELECT COUNT(*) FROM affectation WHERE cle_source LIKE 'F10%'"));
    }

    public function testRechargerLesCorrespondancesNeLesDuppliquePas(): void
    {
        $this->chargerLeJeu();
        $avant = $this->connexion()->fetchOne('SELECT COUNT(*) FROM correspondance');

        self::getContainer()->get(CorrespondancesFloatFixtures::class)->load(self::getContainer()->get(EntityManagerInterface::class));

        self::assertSame($avant, $this->connexion()->fetchOne('SELECT COUNT(*) FROM correspondance'));
    }

    private function chargerLeJeu(): void
    {
        $manager = self::getContainer()->get(EntityManagerInterface::class);
        (new SourcesFixtures())->load($manager);
        self::getContainer()->get(JeuFictifFixtures::class)->load($manager);
        self::getContainer()->get(CorrespondancesFloatFixtures::class)->load($manager);
    }

    private function lancerLImportFloat(): Import
    {
        $imports = self::getContainer()->get(ImportRepository::class);
        $source = self::getContainer()->get(SourceRepository::class)->parCode('float_api') ?? throw new \LogicException('float_api');
        $import = Import::recevoir($imports->prochaineIdentite(), $source, TypeObjet::Affectations, new \DateTimeImmutable());
        $imports->enregistrer($import);
        (self::getContainer()->get(ImporterLotHandler::class))(new ImporterLot($import->id, 'float://api'));

        return $imports->parId($import->id) ?? $import;
    }

    private function connexion(): Connection
    {
        return self::getContainer()->get(Connection::class);
    }
}
