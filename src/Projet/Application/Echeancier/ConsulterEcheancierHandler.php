<?php

declare(strict_types=1);

// Story: US-009

namespace App\Projet\Application\Echeancier;

use App\Projet\Domain\Echeance;
use App\Projet\Domain\EcheanceRepository;
use App\Projet\Domain\NiveauAlerte;
use App\Projet\Domain\RegleEcheanceNonFacturee;
use App\Projet\Domain\SeuilsEcheance;
use App\Projet\Domain\SeuilsRepository;
use App\Projet\Domain\StatutEcheance;
use App\Shared\Domain\Horloge;

/**
 * Échéancier d'un projet : lecture seule. Les alertes sont recalculées par le moteur (EvaluerReglesProjetHandler) à chaque import ou saisie ;
 * le retard et le niveau affichés ici sont calculés à la volée depuis l'horloge.
 * shortcut: sans planificateur, l'alerte enregistrée d'une échéance qui franchit un seuil avec le seul passage du temps ne change qu'au prochain événement ; ajouter une planification quotidienne.
 * Le droit PROJET_VOIR est exigé par l'appelant (voter), comme pour les autres handlers de la fiche.
 */
final readonly class ConsulterEcheancierHandler
{
    public function __construct(
        private EcheanceRepository $echeances,
        private SeuilsRepository $seuils,
        private Horloge $horloge,
    ) {}

    public function __invoke(string $projetId): Echeancier
    {
        $seuils = $this->seuils->echeanceNonFacturee();
        $regle = new RegleEcheanceNonFacturee($seuils);
        $maintenant = $this->horloge->maintenant();
        $echeances = $this->echeances->parProjet($projetId);
        $lignes = array_map(static fn(Echeance $e): LigneEcheancier => new LigneEcheancier(
            $e->id,
            $e->libelle,
            $e->datePrevue,
            $e->montant,
            $e->statut,
            $e->dateFacturation,
            $regle->retardJours($e, $maintenant),
            $regle->niveau($e, $maintenant),
        ), $echeances);

        return new Echeancier(
            $lignes,
            self::plusGrave($lignes, $seuils),
            [] === $echeances ? null : Cents::somme(array_map(static fn(Echeance $e): string => $e->montant, $echeances)),
            [] === $echeances ? null : self::somme($echeances, static fn(StatutEcheance $s): bool => $s->estFacture()),
            [] === $echeances ? null : self::somme($echeances, static fn(StatutEcheance $s): bool => StatutEcheance::Encaissee === $s),
        );
    }

    /**
     * @param list<Echeance>                 $echeances
     * @param \Closure(StatutEcheance): bool $retient
     */
    private static function somme(array $echeances, \Closure $retient): string
    {
        $retenues = array_filter($echeances, static fn(Echeance $e): bool => $retient($e->statut));

        return Cents::somme(array_values(array_map(static fn(Echeance $e): string => $e->montant, $retenues)));
    }

    /** @param list<LigneEcheancier> $lignes */
    private static function plusGrave(array $lignes, SeuilsEcheance $seuils): ?AlerteEcheance
    {
        $retenue = null;
        foreach ($lignes as $ligne) {
            if (null !== $ligne->niveau && (null === $retenue || self::pire($ligne, $retenue))) {
                $retenue = $ligne;
            }
        }
        if (null === $retenue || null === $retenue->niveau) {
            return null;
        }

        return new AlerteEcheance(
            $retenue->niveau,
            $retenue->id,
            $retenue->libelle,
            $retenue->datePrevue,
            $retenue->montant,
            $retenue->retardJours,
            NiveauAlerte::Rouge === $retenue->niveau ? $seuils->rougeJours : $seuils->orangeJours,
        );
    }

    private static function pire(LigneEcheancier $a, LigneEcheancier $b): bool
    {
        return $a->retardJours > $b->retardJours;
    }
}
