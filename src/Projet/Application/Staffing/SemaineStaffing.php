<?php

declare(strict_types=1);

// Story: US-010

namespace App\Projet\Application\Staffing;

use App\Projet\Application\Echeancier\Cents;

/** Une colonne de la fenêtre : le lundi, le numéro ISO de la semaine et les totaux du projet. */
final readonly class SemaineStaffing
{
    public function __construct(public \DateTimeImmutable $debut, public int $numero, public string $ferme, public string $provisoire) {}

    /** Jours affectés du projet cette semaine, ferme et provisoire ensemble (le provisoire compte comme affecté, mais reste dit « provisoire »). */
    public function total(): string
    {
        return Cents::somme([$this->ferme, $this->provisoire]);
    }

    public function aucuneAffectation(): bool
    {
        return '0.00' === $this->ferme && '0.00' === $this->provisoire;
    }
}
