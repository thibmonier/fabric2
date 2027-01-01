<?php

declare(strict_types=1);

// Story: US-062

namespace App\Projet\Domain;

/** Une case du détail : jours saisis et jours non saisis en centièmes. `null` : rien n'est saisi ou rien n'est signalé, jamais un zéro inventé. */
final readonly class CelluleTemps
{
    public function __construct(public ?int $jours, public ?int $nonSaisis) {}
}
