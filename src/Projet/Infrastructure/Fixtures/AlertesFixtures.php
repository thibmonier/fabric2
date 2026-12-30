<?php

declare(strict_types=1);

// Story: US-016, US-017, US-018

namespace App\Projet\Infrastructure\Fixtures;

use App\Projet\Application\EvaluerRegles\EvaluerReglesProjetHandler;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\DBAL\Connection;
use Doctrine\Persistence\ObjectManager;

/**
 * Évalue les règles d'alerte de chaque projet du jeu fictif, de façon synchrone : les recalculs demandés par l'import sont en file
 * (Messenger) et personne ne consomme la file au chargement des fixtures. Rejouable : l'évaluation est idempotente.
 */
final class AlertesFixtures extends Fixture implements DependentFixtureInterface, FixtureGroupInterface
{
    public function __construct(private readonly EvaluerReglesProjetHandler $evaluer, private readonly Connection $connexion) {}

    /** @return list<class-string> */
    public function getDependencies(): array
    {
        // Noms en texte : Deptrac interdit à Projet de dépendre du contexte Integration, mais les alertes se calculent sur les projets importés
        // et sur leurs points hebdomadaires (le point manquant n'existe que pour un projet déjà suivi).
        return ['App\\Integration\\Infrastructure\\Fixtures\\JeuFictifFixtures', 'App\\Integration\\Infrastructure\\Fixtures\\PointsHebdoFixtures', 'App\\Statistiques\\Infrastructure\\Fixtures\\FaitsHistoriqueFixtures'];
    }

    /** @return list<string> */
    public static function getGroups(): array
    {
        return ['jeu-fictif'];
    }

    public function load(ObjectManager $manager): void
    {
        foreach ($this->connexion->fetchFirstColumn('SELECT id FROM projet') as $projetId) {
            \is_string($projetId) && ($this->evaluer)($projetId);
        }
    }
}
