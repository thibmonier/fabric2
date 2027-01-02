<?php

declare(strict_types=1);

// Story: US-060

namespace App\Projet\Infrastructure\Fixtures;

use App\Projet\Domain\Risque;
use App\Projet\Domain\RisqueRepository;
use App\Shared\Domain\Horloge;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\DBAL\Connection;
use Doctrine\Persistence\ObjectManager;

/**
 * Risques majeurs des trois projets de Camille, datés d'après l'horloge : PRJ-001 porte trois risques ouverts (le plafond),
 * PRJ-002 un risque dont l'action est échue depuis 3 jours (bandeau du point hebdomadaire), PRJ-003 aucun (état vide).
 * Rejouable : rien n'est posé tant que la table contient des risques.
 */
final class RisquesFixtures extends Fixture implements DependentFixtureInterface, FixtureGroupInterface
{
    /** @var list<array{string, string, string, string, string, int}> code projet, libellé, gravité, action, responsable, échéance en jours depuis aujourd'hui */
    private const array RISQUES = [
        ['PRJ-001', 'Dépendance à un prestataire unique', 'elevee', 'Sécuriser un second prestataire', 'Camille', 28],
        ['PRJ-001', 'Charge de recette sous-estimée', 'moyenne', 'Rejouer le chiffrage avec le métier', 'Alex', 14],
        ['PRJ-001', 'Environnement de test instable', 'faible', 'Fiabiliser l\'intégration continue', 'Sasha', 7],
        ['PRJ-002', 'Migration des données non rejouable', 'elevee', 'Écrire et rejouer le plan de reprise', 'Camille', -3],
    ];

    public function __construct(private readonly RisqueRepository $risques, private readonly Connection $connexion, private readonly Horloge $horloge) {}

    /** @return list<class-string> */
    public function getDependencies(): array
    {
        // Nom en texte : Deptrac interdit à Projet de dépendre du contexte Integration, qui importe les projets.
        return ['App\\Integration\\Infrastructure\\Fixtures\\JeuFictifFixtures'];
    }

    /** @return list<string> */
    public static function getGroups(): array
    {
        return ['jeu-fictif'];
    }

    public function load(ObjectManager $manager): void
    {
        if (0 !== $this->connexion->fetchOne('SELECT COUNT(*) FROM risque')) {
            return;
        }
        $maintenant = $this->horloge->maintenant();
        $jour = $maintenant->setTimezone(new \DateTimeZone('Europe/Paris'));
        foreach (self::RISQUES as [$code, $libelle, $gravite, $action, $responsable, $jours]) {
            $projet = $this->connexion->fetchOne('SELECT id FROM projet WHERE code = :code', ['code' => $code]);
            if (!\is_string($projet)) {
                continue;
            }
            $this->risques->ajouter(Risque::declarer($this->risques->identifiantSuivant(), $projet, $libelle, $gravite, $action, $responsable, $jour->modify(\sprintf('%+d days', $jours))->format('Y-m-d'), 'camille-cp', $maintenant));
        }
    }
}
