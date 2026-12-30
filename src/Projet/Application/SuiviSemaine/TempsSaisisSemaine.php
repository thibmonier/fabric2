<?php

declare(strict_types=1);

// Story: US-017

namespace App\Projet\Application\SuiviSemaine;

/** Temps saisis de la semaine ISO précédente contre les jours affectés fermes ; sans jour affecté, `attendus` et `manquants` sont nuls. */
final readonly class TempsSaisisSemaine
{
    public function __construct(
        public int $semaine,
        public string $saisis,
        public ?string $attendus,
        public ?string $manquants,
        public ?string $projetLePlusEnRetard,
    ) {}
}
