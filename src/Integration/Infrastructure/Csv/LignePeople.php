<?php

declare(strict_types=1);

// Story: US-067

namespace App\Integration\Infrastructure\Csv;

/** Une ligne de l'export « people » : `heures` ne contient que les semaines renseignées et non nulles, par lundi (AAAA-MM-JJ). */
final readonly class LignePeople
{
    /** @param array<string, float> $heures lundi => heures */
    public function __construct(
        public int $numero,
        public GenreLignePeople $genre,
        public string $nom,
        public string $client,
        public string $projet,
        public array $heures,
    ) {}
}
