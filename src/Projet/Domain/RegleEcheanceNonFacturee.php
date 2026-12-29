<?php

declare(strict_types=1);

// Story: US-009

namespace App\Projet\Domain;

/** Règle d'alerte « échéance non facturée » : le niveau ne dépend que du retard en jours calendaires et du statut, l'heure vient de l'appelant (Horloge). */
final readonly class RegleEcheanceNonFacturee
{
    public const string CODE = 'echeance_non_facturee';

    public function __construct(private SeuilsEcheance $seuils) {}

    /** Jours écoulés depuis la date prévue (voir Echeance::retardJours) ; 0 si facturée. */
    public function retardJours(Echeance $echeance, \DateTimeImmutable $maintenant): int
    {
        return $echeance->retardJours($maintenant);
    }

    public function niveau(Echeance $echeance, \DateTimeImmutable $maintenant): ?NiveauAlerte
    {
        $retard = $this->retardJours($echeance, $maintenant);

        return match (true) {
            $retard >= $this->seuils->rougeJours => NiveauAlerte::Rouge,
            $retard >= $this->seuils->orangeJours => NiveauAlerte::Orange,
            default => null,
        };
    }
}
