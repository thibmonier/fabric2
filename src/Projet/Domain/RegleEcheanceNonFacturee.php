<?php

declare(strict_types=1);

// Story: US-009

namespace App\Projet\Domain;

/** Règle d'alerte « échéance non facturée » : le niveau ne dépend que du retard en jours calendaires et du statut, l'heure vient de l'appelant (Horloge). */
final readonly class RegleEcheanceNonFacturee
{
    public const string CODE = 'echeance_non_facturee';

    public function __construct(private SeuilsEcheance $seuils) {}

    /** Jours écoulés depuis la date prévue ; 0 si l'échéance n'est pas dépassée ou si elle est facturée (plus rien n'est en retard). */
    public function retardJours(Echeance $echeance, \DateTimeImmutable $maintenant): int
    {
        if ($echeance->statut->estFacture()) {
            return 0;
        }
        $jour = new \DateTimeImmutable($maintenant->setTimezone(new \DateTimeZone('Europe/Paris'))->format('Y-m-d'));
        $ecart = $echeance->datePrevue->diff($jour);

        return $ecart->invert ? 0 : (int) $ecart->days;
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
