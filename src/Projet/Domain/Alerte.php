<?php

declare(strict_types=1);

// Story: US-009, US-016

namespace App\Projet\Domain;

/**
 * Alerte ouverte d'un projet : une par échéance (règle d'échéance) ou une par règle de projet (`echeanceId` nul). Une alerte close n'existe plus
 * pour le métier (elle reste en base avec sa date de clôture). Valeur constatée, seuil franchi (texte à deux décimales), unité et phrase d'explication
 * sans donnée personnelle sont figés à l'ouverture et mis à jour à chaque recalcul.
 */
final readonly class Alerte
{
    public function __construct(
        public string $id,
        public string $projetId,
        public ?string $echeanceId,
        public string $regle,
        public NiveauAlerte $niveau,
        public \DateTimeImmutable $ouverteLe,
        public ?string $valeur = null,
        public ?string $seuil = null,
        public ?string $unite = null,
        public ?string $detail = null,
    ) {}
}
