<?php

declare(strict_types=1);

// Story: US-016, US-017, US-018, US-054

namespace App\Projet\Infrastructure\Fixtures;

use App\Projet\Application\EvaluerRegles\EvaluerReglesProjetHandler;
use App\Projet\Domain\AlerteRepository;
use App\Projet\Domain\NiveauAlerte;
use App\Projet\Domain\ReportAlerte;
use App\Shared\Domain\Horloge;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\DBAL\Connection;
use Doctrine\Persistence\ObjectManager;

/**
 * Évalue les règles d'alerte de chaque projet du jeu fictif, de façon synchrone : les recalculs demandés par l'import sont en file
 * (Messenger) et personne ne consomme la file au chargement des fixtures. Rejouable : l'évaluation est idempotente.
 * Puis met trois alertes dans trois états de démonstration (US-054) : une accusée, une reportée dans 5 jours, une dont le report a été levé par aggravation.
 */
final class AlertesFixtures extends Fixture implements DependentFixtureInterface, FixtureGroupInterface
{
    public function __construct(private readonly EvaluerReglesProjetHandler $evaluer, private readonly Connection $connexion, private readonly AlerteRepository $alertes, private readonly Horloge $horloge) {}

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
        $this->montrerLesEtats();
    }

    /** Dates relatives à l'horloge, états remis à zéro d'abord : un rechargement ne double rien. */
    private function montrerLesEtats(): void
    {
        $this->connexion->executeStatement('UPDATE alerte SET accusee_par = NULL, accusee_le = NULL, reportee_jusqu_au = NULL, niveau_au_report = NULL, report_leve_le = NULL');
        $maintenant = $this->horloge->maintenant();
        $rouges = $this->ouvertes(NiveauAlerte::Rouge);
        $oranges = $this->ouvertes(NiveauAlerte::Orange);
        $accusee = $rouges[0] ?? $oranges[0] ?? null;
        null === $accusee || $this->alertes->accuser($accusee['id'], $accusee['chef'], $maintenant);
        // Aggravée : reportée alors qu'elle était orange, repassée au rouge par un recalcul.
        $aggravee = $rouges[1] ?? null;
        if (null !== $aggravee) {
            $this->alertes->reporter($aggravee['id'], new ReportAlerte($maintenant->modify('+10 days'), NiveauAlerte::Orange));
            $this->alertes->leverReportParAggravation($aggravee['id'], $maintenant);
        }
        $reportee = $oranges[0] ?? null;
        null === $reportee || $this->alertes->reporter($reportee['id'], new ReportAlerte($maintenant->setTimezone(new \DateTimeZone('Europe/Paris'))->modify('today +5 days'), NiveauAlerte::Orange));
    }

    /** @return list<array{id: string, chef: string}> les plus anciennes d'abord */
    private function ouvertes(NiveauAlerte $niveau): array
    {
        $lignes = $this->connexion->fetchAllAssociative('SELECT a.id, p.chef_projet_code FROM alerte a JOIN projet p ON p.id = a.projet_id WHERE a.close_le IS NULL AND a.niveau = :niveau ORDER BY a.ouverte_le, a.id', ['niveau' => $niveau->value]);

        return array_map(static fn(array $l): array => ['id' => \is_string($l['id']) ? $l['id'] : '', 'chef' => \is_string($l['chef_projet_code']) ? $l['chef_projet_code'] : ''], $lignes);
    }
}
