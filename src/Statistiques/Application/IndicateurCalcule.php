<?php

declare(strict_types=1);

// Story: US-006, US-008

namespace App\Statistiques\Application;

/**
 * Un indicateur avec sa formule et ses termes, tels que l'écran et l'API les affichent (NFR-020) ; `valeur` nulle : non calculé.
 * Masqué (US-008) : valeur et termes sont vides dès ici, avant toute sérialisation, et `raisonMasquage` dit pourquoi.
 */
final readonly class IndicateurCalcule
{
    /** @param array<string, ?string> $termes jours, euros ou pourcentage de chaque terme de la formule, nul si non saisi (ou masqué) ; $montant la marge à terminaison en euros (US-045), nulle comme sa valeur */
    public function __construct(public string $formule, public array $termes, public ?string $valeur, public ?string $raisonMasquage = null, public ?string $montant = null) {}

    public function statut(): StatutIndicateur
    {
        return match (true) {
            null !== $this->raisonMasquage => StatutIndicateur::Masque,
            null === $this->valeur => StatutIndicateur::NonCalculable,
            default => StatutIndicateur::Calcule,
        };
    }
}
