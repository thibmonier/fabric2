<?php

declare(strict_types=1);

// Story: US-009, US-039

namespace App\Projet\Domain;

/** Échéance de facturation d'un projet ; `montant` est un décimal en texte (« 14400.00 »), jamais un flottant. */
final readonly class Echeance
{
    public function __construct(
        public string $id,
        public string $projetId,
        public string $libelle,
        public \DateTimeImmutable $datePrevue,
        public string $montant,
        public StatutEcheance $statut,
        public ?\DateTimeImmutable $dateFacturation,
    ) {}

    /** Jours calendaires écoulés depuis la date prévue ; 0 si elle n'est pas dépassée ou si l'échéance est facturée (plus rien n'est en retard). */
    public function retardJours(\DateTimeImmutable $maintenant): int
    {
        if ($this->statut->estFacture()) {
            return 0;
        }
        $jour = new \DateTimeImmutable($maintenant->setTimezone(new \DateTimeZone('Europe/Paris'))->format('Y-m-d'));
        $ecart = $this->datePrevue->diff($jour);

        return $ecart->invert ? 0 : (int) $ecart->days;
    }
}
