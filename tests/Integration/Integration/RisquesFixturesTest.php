<?php

declare(strict_types=1);

namespace App\Tests\Integration\Integration;

use App\Integration\Infrastructure\Fixtures\JeuFictifFixtures;
use App\Integration\Infrastructure\Fixtures\PointsHebdoFixtures;
use App\Integration\Infrastructure\Fixtures\SourcesFixtures;
use App\Projet\Application\PointHebdoNouveau\PointHebdoNouveau;
use App\Projet\Application\PointHebdoNouveau\PointHebdoNouveauHandler;
use App\Projet\Infrastructure\Fixtures\RisquesFixtures;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-060 (démo) : trois états sur les projets de Camille, un projet à trois risques, un à action échue depuis 3 jours, un sans risque.
final class RisquesFixturesTest extends KernelTestCase
{
    use ResetDatabase;

    public function testLesTroisEtatsSontVisiblesSurLesProjetsDeCamille(): void
    {
        $this->charger();

        self::assertSame(3, $this->ouverts('PRJ-001'));
        self::assertSame(1, $this->ouverts('PRJ-002'));
        self::assertSame(0, $this->ouverts('PRJ-003'));
        self::assertSame([], $this->echus('PRJ-001'));
        self::assertSame([3], $this->echus('PRJ-002'));
        self::assertSame([], $this->echus('PRJ-003'));
    }

    public function testLesTroisGravitesSontRepresentees(): void
    {
        $this->charger();

        self::assertSame(['elevee', 'faible', 'moyenne'], $this->connexion()->fetchFirstColumn('SELECT DISTINCT gravite FROM risque ORDER BY gravite'));
    }

    public function testRechargerNeDuppliquePasLesRisques(): void
    {
        $this->charger();
        $avant = $this->connexion()->fetchOne('SELECT COUNT(*) FROM risque');

        self::getContainer()->get(RisquesFixtures::class)->load(self::getContainer()->get(EntityManagerInterface::class));

        self::assertSame(4, $avant);
        self::assertSame($avant, $this->connexion()->fetchOne('SELECT COUNT(*) FROM risque'));
    }

    public function testLePointDeLaSemaineResteVidePourCamille(): void
    {
        $this->charger();

        self::assertSame(0, $this->connexion()->fetchOne("SELECT COUNT(*) FROM point_hebdo h JOIN projet p ON p.id = h.projet_id WHERE p.chef_projet_code = 'camille-cp' AND h.semaine = :s", ['s' => \App\Tests\Support\HorlogeFigee::relatif('monday this week')->format('Y-m-d')]));
    }

    private function charger(): void
    {
        $manager = self::getContainer()->get(EntityManagerInterface::class);
        (new SourcesFixtures())->load($manager);
        self::getContainer()->get(JeuFictifFixtures::class)->load($manager);
        self::getContainer()->get(PointsHebdoFixtures::class)->load($manager);
        self::getContainer()->get(RisquesFixtures::class)->load($manager);
    }

    private function ouverts(string $code): int
    {
        $nombre = $this->connexion()->fetchOne("SELECT COUNT(*) FROM risque r JOIN projet p ON p.id = r.projet_id WHERE p.code = :c AND r.statut = 'ouvert'", ['c' => $code]);

        return \is_int($nombre) ? $nombre : 0;
    }

    /** @return list<int> jours de retard des actions échues du point à ouvrir */
    private function echus(string $code): array
    {
        $projet = $this->connexion()->fetchOne('SELECT id FROM projet WHERE code = :c', ['c' => $code]);
        $nouveau = self::getContainer()->get(PointHebdoNouveauHandler::class)(new PointHebdoNouveau(\is_string($projet) ? $projet : ''));

        return array_map(static fn($s): int => $s->joursDeRetard ?? 0, $nouveau->risquesEchus);
    }

    private function connexion(): Connection
    {
        return self::getContainer()->get(Connection::class);
    }
}
