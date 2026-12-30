<?php

declare(strict_types=1);

// Story: US-019

namespace App\Statistiques\Domain;

/** Ce qu'on sait d'une personne facturable pour une semaine (le lundi) : sa capacité et ses jours ferme, provisoire et de congés, sans aucun motif d'absence. */
final readonly class ActivitePersonneSemaine
{
    public function __construct(
        public \DateTimeImmutable $semaine,
        public Quantite $capacite,
        public Quantite $ferme,
        public Quantite $provisoire,
        public Quantite $conges,
    ) {}

    /** Une seule catégorie par semaine : les congés de la semaine entière d'abord, puis le ferme, le provisoire, enfin sans mission. */
    public function categorie(): CategorieActivite
    {
        return match (true) {
            $this->enConges() => CategorieActivite::Conges,
            !$this->ferme->estNul() => CategorieActivite::Ferme,
            !$this->provisoire->estNul() => CategorieActivite::Provisoire,
            default => CategorieActivite::SansMission,
        };
    }

    private function enConges(): bool
    {
        return !$this->capacite->estNul() && !$this->capacite->plusGrandQue($this->conges);
    }
}
