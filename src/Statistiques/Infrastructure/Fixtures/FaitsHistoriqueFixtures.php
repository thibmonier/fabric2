<?php

declare(strict_types=1);

// Story: US-006, US-022

namespace App\Statistiques\Infrastructure\Fixtures;

use App\Shared\Domain\Horloge;
use App\Statistiques\Application\RecalculerFaits;
use App\Statistiques\Application\RecalculerFaitsHandler;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\DBAL\Connection;
use Doctrine\Persistence\ObjectManager;

/**
 * Faits quotidiens de chaque projet sur les huit dernières semaines, recalculés par le vrai handler d'après les temps et les restes à faire datés
 * du jeu fictif : les petites courbes « 8 semaines » ont une histoire, cohérente avec le consommé et l'atterrissage. Rejouable : l'écriture est un upsert.
 */
final class FaitsHistoriqueFixtures extends Fixture implements DependentFixtureInterface, FixtureGroupInterface
{
    private const int JOURS = 56;

    public function __construct(private readonly RecalculerFaitsHandler $recalculer, private readonly Connection $connexion, private readonly Horloge $horloge) {}

    /** @return list<class-string> */
    public function getDependencies(): array
    {
        // Nom en texte : le jeu fictif appartient au contexte Integration, que Statistiques ne connaît pas (Deptrac).
        return ['App\\Integration\\Infrastructure\\Fixtures\\JeuFictifFixtures'];
    }

    /** @return list<string> */
    public static function getGroups(): array
    {
        return ['jeu-fictif'];
    }

    public function load(ObjectManager $manager): void
    {
        $aujourdhui = new \DateTimeImmutable($this->horloge->maintenant()->setTimezone(new \DateTimeZone('Europe/Paris'))->format('Y-m-d'));
        foreach ($this->connexion->fetchFirstColumn('SELECT id FROM projet') as $projet) {
            for ($decalage = self::JOURS; $decalage >= 0; --$decalage) {
                \is_string($projet) && ($this->recalculer)(new RecalculerFaits($projet, $aujourdhui->modify(\sprintf('-%d days', $decalage))));
            }
        }
    }
}
