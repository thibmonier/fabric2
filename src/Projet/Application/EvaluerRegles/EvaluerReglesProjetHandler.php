<?php

declare(strict_types=1);

// Story: US-016, US-054

namespace App\Projet\Application\EvaluerRegles;

use App\Projet\Application\Echeancier\RecalculerEcheancesHandler;
use App\Projet\Domain\Alerte;
use App\Projet\Domain\AlerteRepository;
use App\Projet\Domain\SanteProjets;
use App\Projet\Domain\Statut;
use App\Projet\Domain\TransactionProjet;
use App\Shared\Domain\Horloge;

/**
 * Recalcule les alertes et la santé d'un projet : une seule alerte ouverte par règle, niveau et valeur mis à jour, clôture datée quand la cause disparaît.
 * Idempotent. Les lectures et le calcul précèdent toute écriture, puis les écritures s'appliquent en une transaction : un échec ne laisse aucune alerte fausse.
 */
final readonly class EvaluerReglesProjetHandler
{
    public function __construct(
        private EvaluationProjet $evaluation,
        private AlerteRepository $alertes,
        private RecalculerEcheancesHandler $echeances,
        private SanteProjets $sante,
        private TransactionProjet $transaction,
        private Horloge $horloge,
    ) {}

    public function __invoke(string $projetId): Statut
    {
        $evaluation = $this->evaluation->evaluer($projetId);
        $maintenant = $this->horloge->maintenant();

        return $this->transaction->dans(function () use ($projetId, $evaluation, $maintenant): Statut {
            $this->synchroniser($projetId, $evaluation, $maintenant);
            ($this->echeances)($projetId);
            $statut = Statut::depuisNiveaux(array_map(static fn(Alerte $a) => $a->niveau, $this->alertes->ouvertesDuProjet($projetId)));
            $this->sante->enregistrer($projetId, new \DateTimeImmutable($maintenant->setTimezone(new \DateTimeZone('Europe/Paris'))->format('Y-m-d')), $statut);

            return $statut;
        });
    }

    private function synchroniser(string $projetId, Evaluation $evaluation, \DateTimeImmutable $maintenant): void
    {
        $ouvertes = [];
        foreach ($this->alertes->ouvertesDuProjet($projetId) as $alerte) {
            null !== $alerte->echeanceId || $ouvertes[$alerte->regle] = $alerte;
        }
        foreach ($evaluation->resultats as $resultat) {
            $existante = $ouvertes[$resultat->regle] ?? null;
            unset($ouvertes[$resultat->regle]);
            if (null === $existante) {
                $this->alertes->ouvrir(new Alerte($this->alertes->identifiantSuivant(), $projetId, null, $resultat->regle, $resultat->niveau, $maintenant, $resultat->valeur, $resultat->seuil, $resultat->unite, $resultat->detail));
            } elseif ([$existante->niveau, $existante->valeur, $existante->seuil, $existante->detail] !== [$resultat->niveau, $resultat->valeur, $resultat->seuil, $resultat->detail]) {
                $this->alertes->actualiser($existante->id, $resultat->niveau, $resultat->valeur, $resultat->seuil, $resultat->detail);
                // Aggravation : le report est levé, l'alerte reparaît (ADR-013).
                $existante->reportAAggraver($resultat->niveau) && $this->alertes->leverReportParAggravation($existante->id, $maintenant);
            }
        }
        // Cause disparue : l'alerte se ferme seule, avec sa date.
        foreach ($ouvertes as $disparue) {
            $this->alertes->clore($disparue->id, $maintenant);
        }
    }
}
