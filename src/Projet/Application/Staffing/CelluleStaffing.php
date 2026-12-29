<?php

declare(strict_types=1);

// Story: US-010

namespace App\Projet\Application\Staffing;

/** Jours d'une semaine (décimaux en texte, « 0.00 » quand rien) : ferme, provisoire, et absence (jours seulement). */
final readonly class CelluleStaffing
{
    public function __construct(public string $ferme = '0.00', public string $provisoire = '0.00', public string $absence = '0.00') {}

    /** Ni affectation ni absence : la case dit « Aucune affectation ». */
    public function estVide(): bool
    {
        return '0.00' === $this->ferme && '0.00' === $this->provisoire && '0.00' === $this->absence;
    }

    public function aUneAffectation(): bool
    {
        return '0.00' !== $this->ferme || '0.00' !== $this->provisoire;
    }
}
