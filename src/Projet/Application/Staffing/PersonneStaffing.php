<?php

declare(strict_types=1);

// Story: US-010

namespace App\Projet\Application\Staffing;

final readonly class PersonneStaffing
{
    /** @param list<CelluleStaffing> $cellules une par semaine de la fenêtre */
    public function __construct(public string $nom, public ?string $profil, public array $cellules, public string $totalAffecte) {}
}
