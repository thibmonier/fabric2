<?php

declare(strict_types=1);

// Story: US-020

namespace App\Statistiques\Domain;

/** Position d'un chiffre face à sa cible ; le niveau se dit toujours en toutes lettres, jamais par la seule couleur. */
enum NiveauCible: string
{
    case SousLaCible = "sous";
    case DansLaCible = "dans";
    case AuDessus = "au_dessus";

    /** @return ?self null sans aucune cible : il n y a rien à juger */
    public static function evaluer(Quantite $valeur, ?Quantite $min, ?Quantite $max): ?self
    {
        return match (true) {
            null === $min && null === $max => null,
            null !== $min && $min->plusGrandQue($valeur) => self::SousLaCible,
            null !== $max && $valeur->plusGrandQue($max) => self::AuDessus,
            default => self::DansLaCible,
        };
    }

    public function libelle(): string
    {
        return match ($this) {
            self::SousLaCible => "Sous la cible",
            self::DansLaCible => "Dans la cible",
            self::AuDessus => "Au-dessus de la cible",
        };
    }
}
