<?php

declare(strict_types=1);

// Story: US-009, US-016

namespace App\Projet\Application\Echeancier;

use App\Projet\Domain\Alerte;
use App\Projet\Domain\AlerteRepository;
use App\Projet\Domain\Echeance;
use App\Projet\Domain\EcheanceRepository;
use App\Projet\Domain\NiveauAlerte;
use App\Projet\Domain\RegleEcheanceNonFacturee;
use App\Projet\Domain\SeuilsEcheance;
use App\Projet\Domain\SeuilsRepository;
use App\Shared\Domain\Horloge;

/**
 * Recalcule les alertes « échéance non facturée » d'un projet : ouvre, fait évoluer ou clôt, une seule alerte ouverte par échéance.
 * Idempotent : le rejouer ne change rien. L'heure vient de l'Horloge.
 */
final readonly class RecalculerEcheancesHandler
{
    public function __construct(
        private EcheanceRepository $echeances,
        private AlerteRepository $alertes,
        private SeuilsRepository $seuils,
        private Horloge $horloge,
    ) {}

    public function __invoke(string $projetId): void
    {
        $regle = new RegleEcheanceNonFacturee($this->seuils->echeanceNonFacturee());
        $maintenant = $this->horloge->maintenant();
        $ouvertes = [];
        foreach ($this->alertes->ouvertesDuProjet($projetId) as $alerte) {
            // Les alertes de règles de projet (sans échéance) sont celles du moteur (EvaluerReglesProjetHandler).
            null === $alerte->echeanceId || $ouvertes[$alerte->echeanceId] = $alerte;
        }

        $seuils = $this->seuils->echeanceNonFacturee();
        foreach ($this->echeances->parProjet($projetId) as $echeance) {
            $this->synchroniser($echeance, $regle->niveau($echeance, $maintenant), $regle->retardJours($echeance, $maintenant), $seuils, $ouvertes[$echeance->id] ?? null, $maintenant);
        }
    }

    private function synchroniser(Echeance $echeance, ?NiveauAlerte $niveau, int $retard, SeuilsEcheance $seuils, ?Alerte $existante, \DateTimeImmutable $maintenant): void
    {
        if (null === $niveau) {
            if (null !== $existante) {
                $this->alertes->clore($existante->id, $maintenant);
            }

            return;
        }
        $valeur = \sprintf('%d.00', $retard);
        $seuil = \sprintf('%d.00', NiveauAlerte::Rouge === $niveau ? $seuils->rougeJours : $seuils->orangeJours);
        $detail = \sprintf('Échéance « %s » de %s € à facturer depuis %d jours.', $echeance->libelle, number_format((float) $echeance->montant, 2, ',', ' '), $retard);
        if (null === $existante) {
            $this->alertes->ouvrir(new Alerte($this->alertes->identifiantSuivant(), $echeance->projetId, $echeance->id, RegleEcheanceNonFacturee::CODE, $niveau, $maintenant, $valeur, $seuil, 'jours', $detail));

            return;
        }
        // Le retard grandit chaque jour : la valeur suit, l'alerte reste la même.
        if ($niveau !== $existante->niveau || $valeur !== $existante->valeur || $seuil !== $existante->seuil) {
            $this->alertes->actualiser($existante->id, $niveau, $valeur, $seuil, $detail);
        }
    }
}
