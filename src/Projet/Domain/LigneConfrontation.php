<?php

declare(strict_types=1);

// Story: US-063

namespace App\Projet\Domain;

/**
 * Une ligne de la confrontation : un profil (null : affectations sans profil) ou le total du projet. `reste`, `ecart` et `fin` sont absents quand le reste à faire
 * n'est pas saisi : jamais un zéro. `ferme` et `provisoire` sont les jours affectés en centièmes sur l'horizon lu.
 */
final readonly class LigneConfrontation
{
    public function __construct(
        public ?string $profil,
        public ?int $reste,
        public int $ferme,
        public int $provisoire,
        public ?EcartStaffing $ecart,
        public ?FinResultante $fin,
    ) {}

    /** @param list<SemaineAffectee> $semaines */
    public static function de(?string $profil, ?int $reste, array $semaines): self
    {
        $ferme = array_sum(array_map(static fn(SemaineAffectee $s): int => $s->ferme, $semaines));
        $provisoire = array_sum(array_map(static fn(SemaineAffectee $s): int => $s->provisoire, $semaines));

        return new self($profil, $reste, $ferme, $provisoire, null === $reste ? null : EcartStaffing::calculer($reste, $semaines), null === $reste ? null : FinResultante::calculer($reste, $semaines));
    }
}
