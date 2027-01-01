<?php

declare(strict_types=1);

namespace App\Tests\Integration\Integration;

use App\Integration\Infrastructure\Fixtures\JeuFictifFixtures;
use App\Integration\Infrastructure\Fixtures\PointsHebdoFixtures;
use App\Integration\Infrastructure\Fixtures\SourcesFixtures;
use App\Tests\Support\HorlogeFigee;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-042 CA-4 : Camille ouvre le point hebdomadaire de ses trois projets et le formulaire est vide ; un autre responsable garde son point (état « fait »).
final class PointsHebdoFixturesTest extends KernelTestCase
{
    use ResetDatabase;

    public function testAucunPointDeLaSemaineNEstPoseSurLesTroisProjetsDeCamille(): void
    {
        $this->charger();

        self::assertSame(0, $this->nombreDePoints("p.chef_projet_code = 'camille-cp'", 0));
        self::assertSame(3, $this->nombreDePoints("p.chef_projet_code = 'camille-cp'", 1), 'La semaine précédente reste pour la tendance.');
    }

    public function testLesProjetsDesAutresResponsablesGardentLeurPointDeLaSemaine(): void
    {
        $this->charger();

        self::assertGreaterThan(0, $this->nombreDePoints("p.chef_projet_code <> 'camille-cp'", 0));
    }

    public function testRechargerNeDuppliquePasLesPoints(): void
    {
        $this->charger();
        $avant = $this->connexion()->fetchOne('SELECT COUNT(*) FROM point_hebdo');

        self::getContainer()->get(PointsHebdoFixtures::class)->load(self::getContainer()->get(EntityManagerInterface::class));

        self::assertSame($avant, $this->connexion()->fetchOne('SELECT COUNT(*) FROM point_hebdo'));
    }

    private function charger(): void
    {
        $manager = self::getContainer()->get(EntityManagerInterface::class);
        (new SourcesFixtures())->load($manager);
        self::getContainer()->get(JeuFictifFixtures::class)->load($manager);
        self::getContainer()->get(PointsHebdoFixtures::class)->load($manager);
    }

    private function nombreDePoints(string $filtre, int $semainesEnArriere): int
    {
        $lundi = (HorlogeFigee::relatif('monday this week'))->modify(\sprintf('-%d weeks', $semainesEnArriere))->format('Y-m-d');
        $nombre = $this->connexion()->fetchOne("SELECT COUNT(*) FROM point_hebdo h JOIN projet p ON p.id = h.projet_id WHERE h.semaine = :s AND $filtre", ['s' => $lundi]);

        return \is_int($nombre) ? $nombre : 0;
    }

    private function connexion(): Connection
    {
        return self::getContainer()->get(Connection::class);
    }
}
