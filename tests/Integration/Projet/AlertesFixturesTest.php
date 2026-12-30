<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Integration\Infrastructure\Fixtures\JeuFictifFixtures;
use App\Integration\Infrastructure\Fixtures\SourcesFixtures;
use App\Projet\Infrastructure\Fixtures\AlertesFixtures;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-017 : après le jeu fictif, la démonstration montre de vraies alertes calculées et une santé par projet.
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
        self::assertSame(0, (int) $connexion->fetchOne('SELECT COUNT(*) FROM alerte'));

        $conteneur->get(AlertesFixtures::class)->load($manager);

        self::assertGreaterThan(0, (int) $connexion->fetchOne('SELECT COUNT(*) FROM alerte WHERE close_le IS NULL'));
        self::assertSame((int) $connexion->fetchOne('SELECT COUNT(*) FROM projet'), (int) $connexion->fetchOne('SELECT COUNT(DISTINCT projet_id) FROM fait_quotidien_projet WHERE sante_calculee IS NOT NULL'));
    }
}
