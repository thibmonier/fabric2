<?php

declare(strict_types=1);

// Story: US-009

namespace App\Projet\Application\Echeancier;

/**
 * Échéancier d'un projet : lignes, alerte la plus grave et totaux (décimaux en texte). Mêmes données pour l'écran et l'API.
 * Masqué (US-008), aucun montant ne sort d'ici et `raisonMasquage` dit pourquoi : jamais seulement caché dans un gabarit.
 */
final readonly class Echeancier
{
    /** @param list<LigneEcheancier> $lignes */
    public function __construct(
        public array $lignes,
        public ?AlerteEcheance $alerte,
        public ?string $montantTotal,
        public ?string $montantFacture,
        public ?string $montantEncaisse,
        public ?string $raisonMasquage = null,
    ) {}

    public function masquer(string $raison): self
    {
        return new self(
            array_map(static fn(LigneEcheancier $l): LigneEcheancier => $l->sansMontant(), $this->lignes),
            $this->alerte?->sansMontant(),
            null,
            null,
            null,
            $raison,
        );
    }
}
