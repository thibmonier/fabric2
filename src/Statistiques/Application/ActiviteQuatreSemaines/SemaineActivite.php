<?php

declare(strict_types=1);

// Story: US-019

namespace App\Statistiques\Application\ActiviteQuatreSemaines;

use App\Statistiques\Domain\NiveauIntercontrat;
use App\Statistiques\Domain\TauxIntercontrat;

/** Une semaine : effectifs de personnes facturables par catégorie, taux d'intercontrat (absent sans personne disponible) et son niveau. */
final readonly class SemaineActivite
{
    public function __construct(
        public \DateTimeImmutable $debut,
        public int $numero,
        public int $ferme,
        public int $provisoire,
        public int $conges,
        public int $sansMission,
        public ?TauxIntercontrat $taux,
        public NiveauIntercontrat $niveau,
    ) {}

    /** Personnes facturables qui ne sont pas en congés : la base du taux. */
    public function disponibles(): int
    {
        return $this->ferme + $this->provisoire + $this->sansMission;
    }
}
