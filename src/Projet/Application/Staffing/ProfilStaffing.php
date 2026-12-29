<?php

declare(strict_types=1);

// Story: US-010

namespace App\Projet\Application\Staffing;

final readonly class ProfilStaffing
{
    /** @param list<CelluleStaffing> $cellules ferme et provisoire par semaine (l'absence n'est pas portée par un profil) */
    public function __construct(public string $profil, public array $cellules, public string $total) {}
}
