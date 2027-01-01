<?php

declare(strict_types=1);

// Story: US-057

namespace App\Statistiques\Application\ConsulterDashboardProjets;

/** Colonnes triables du tableau des projets actifs ; la dérive (décroissante) est le tri par défaut, la marge finale révèle les coûts. */
enum ColonneProjets: string
{
    case Derive = 'derive';
    case Nom = 'nom';
    case Vendu = 'vendu';
    case Consomme = 'consomme';
    case MargeFinale = 'marge_finale';

    /** Valeur inconnue ou absente : tri par défaut, jamais d'erreur (le paramètre vient de l'adresse). */
    public static function depuis(?string $valeur): self
    {
        return null === $valeur ? self::Derive : (self::tryFrom($valeur) ?? self::Derive);
    }

    public function libelle(): string
    {
        return match ($this) {
            self::Derive => 'dérive',
            self::Nom => 'projet',
            self::Vendu => 'vendu',
            self::Consomme => 'consommé',
            self::MargeFinale => 'marge finale',
        };
    }

    public function revelerCout(): bool
    {
        return self::MargeFinale === $this;
    }
}
