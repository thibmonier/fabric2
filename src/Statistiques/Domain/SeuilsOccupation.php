<?php

declare(strict_types=1);

// Story: US-046

namespace App\Statistiques\Domain;

/** Seuils du taux d'occupation en pourcentage (maquette : 80 % et 100 %), lus en base et modifiables sans redéploiement (ADR-012). */
final readonly class SeuilsOccupation
{
    public function __construct(public Quantite $sousCharge, public Quantite $surcharge)
    {
        if ($sousCharge->estNul() || $sousCharge->estNegatif()) {
            throw new \InvalidArgumentException('Le seuil de sous-charge doit être positif.');
        }
        if (!$surcharge->plusGrandQue($sousCharge)) {
            throw new \InvalidArgumentException('Le seuil de surcharge doit dépasser le seuil de sous-charge.');
        }
    }
}
