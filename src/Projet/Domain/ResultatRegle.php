<?php

declare(strict_types=1);

// Story: US-016

namespace App\Projet\Domain;

/** Alerte que produit une règle : valeur constatée et seuil franchi (texte à deux décimales), unité (pct, jours) et phrase sans donnée personnelle. */
final readonly class ResultatRegle
{
    public function __construct(
        public string $regle,
        public NiveauAlerte $niveau,
        public string $valeur,
        public string $seuil,
        public string $unite,
        public string $detail,
    ) {}
}
