<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Integration\Infrastructure\Fixtures\JeuFictifFixtures;
use App\Integration\Infrastructure\Fixtures\PointsHebdoFixtures;
use App\Integration\Infrastructure\Fixtures\SourcesFixtures;
use App\Projet\Infrastructure\Fixtures\AlertesFixtures;
use App\Tests\Support\HorlogeFigee;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-017, US-018 : après le jeu fictif, la démonstration montre de vraies alertes calculées et une santé par projet.
final class AlertesFixturesTest extends KernelTestCase
{
    use ResetDatabase;

    public function testLesFixturesEvaluentLesProjetsEtOuvrentLesAlertes(): void
    {
        self::bootKernel();
        $conteneur = self::getContainer();
        $manager = $conteneur->get(EntityManagerInterface::class);
        (new SourcesFixtures())->load($manager);
        $conteneur->get(JeuFictifFixtures::class)->load($manager);
        $connexion = $conteneur->get(Connection::class);
        self::assertEquals(0, $connexion->fetchOne('SELECT COUNT(*) FROM alerte'));

        $conteneur->get(AlertesFixtures::class)->load($manager);

        self::assertGreaterThan(0, $connexion->fetchOne('SELECT COUNT(*) FROM alerte WHERE close_le IS NULL'));
        self::assertEquals($connexion->fetchOne('SELECT COUNT(*) FROM projet'), $connexion->fetchOne('SELECT COUNT(DISTINCT projet_id) FROM fait_quotidien_projet WHERE sante_calculee IS NOT NULL'));
    }

    // US-018 : l'accueil du directeur de la démonstration montre un projet critique (décision à prendre), un orange analysé (à surveiller)
    // et tous les projets ne sont pas en alerte « point hebdomadaire manquant ».
    public function testLeJeuFictifMontreDesDecisionsAPrendreEtUnProjetAnalyse(): void
    {
        self::bootKernel();
        $conteneur = self::getContainer();
        $manager = $conteneur->get(EntityManagerInterface::class);
        (new SourcesFixtures())->load($manager);
        $conteneur->get(JeuFictifFixtures::class)->load($manager);
        $conteneur->get(PointsHebdoFixtures::class)->load($manager);
        $conteneur->get(AlertesFixtures::class)->load($manager);
        $connexion = $conteneur->get(Connection::class);
        $lundi = (HorlogeFigee::relatif('monday this week'))->format('Y-m-d');
        $derniere = '(SELECT sante_calculee FROM fait_quotidien_projet q WHERE q.projet_id = p.id ORDER BY q.jour DESC LIMIT 1)';

        self::assertGreaterThanOrEqual(1, $connexion->fetchOne("SELECT COUNT(*) FROM projet p WHERE $derniere = 'rouge'"), 'Au moins un projet critique.');
        self::assertGreaterThanOrEqual(1, $connexion->fetchOne("SELECT COUNT(*) FROM projet p WHERE $derniere = 'orange' AND EXISTS (SELECT 1 FROM point_hebdo h WHERE h.projet_id = p.id AND h.semaine = :lundi)", ['lundi' => $lundi]), 'Au moins un orange analysé cette semaine.');
        self::assertGreaterThanOrEqual(1, $connexion->fetchOne('SELECT COUNT(*) FROM point_hebdo WHERE semaine = :lundi', ['lundi' => $lundi]));
        $manquants = $connexion->fetchOne("SELECT COUNT(DISTINCT projet_id) FROM alerte WHERE regle = 'point_hebdo_manquant' AND close_le IS NULL");
        $projets = $connexion->fetchOne('SELECT COUNT(*) FROM projet');
        self::assertTrue(is_numeric($manquants) && is_numeric($projets) && $manquants < $projets, 'Tous les projets ne sont pas en alerte de point hebdomadaire manquant.');
    }
}
