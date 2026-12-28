<?php

declare(strict_types=1);

// Story: US-006

namespace App\Statistiques\Domain;

/** Avancement = consommé / atterrissage, en pourcentage (CDC §10). */
final class Avancement
{
    public const string FORMULE = 'consomme / atterrissage';

    /** Non calculé sans atterrissage ; 0 % quand rien n'est à faire ni consommé (jamais de division par zéro). */
    public static function pourcentage(Quantite $consomme, ?Quantite $atterrissage): ?string
    {
        if (null === $atterrissage) {
            return null;
        }

        return $atterrissage->estNul() ? Quantite::zero()->enTexte() : $consomme->enPourcentDe($atterrissage);
    }
}
