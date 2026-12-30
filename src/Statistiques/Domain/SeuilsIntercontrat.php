<?php

declare(strict_types=1);

// Story: US-019

namespace App\Statistiques\Domain;

/** Seuils d'intercontrat hebdomadaire en pourcentage (CDC § 10 : 10 % et 15 %), lus en base et modifiables sans redéploiement. */
final readonly class SeuilsIntercontrat
{
    public function __construct(public Quantite $orange, public Quantite $rouge)
    {
        if ($orange->estNul() || $orange->estNegatif()) {
            throw new \InvalidArgumentException('Le seuil orange d\'intercontrat doit être positif.');
        }
        if (!$rouge->plusGrandQue($orange)) {
            throw new \InvalidArgumentException('Le seuil rouge d\'intercontrat doit dépasser le seuil orange.');
        }
    }
}
