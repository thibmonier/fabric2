<?php

declare(strict_types=1);

// Story: US-062

namespace App\Projet\Application\ConsulterTemps;

use App\Projet\Domain\DetailTemps;

/** Détail des temps d'un projet sur une période (du lundi `du` au dimanche `au`) et fraîcheur de l'import le plus récent (`null` : aucun import abouti). Mêmes données pour l'écran et l'API. */
final readonly class TempsDuProjet
{
    public function __construct(
        public string $projetId,
        public \DateTimeImmutable $du,
        public \DateTimeImmutable $au,
        public DetailTemps $detail,
        public ?\DateTimeImmutable $fraicheur,
    ) {}
}
