<?php

declare(strict_types=1);

// Story: US-062

namespace App\Projet\Domain;

/** Une ligne du détail (une personne, un profil ou un lot), une cellule par semaine demandée ; `total` est `null` sans aucun temps. */
final readonly class LigneDetailTemps
{
    /** @param list<CelluleTemps> $cellules */
    public function __construct(public string $libelle, public array $cellules, public ?int $total) {}
}
